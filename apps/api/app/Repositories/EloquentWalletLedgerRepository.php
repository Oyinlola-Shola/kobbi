<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\BachsProtocolConstants;
use App\Constants\PaginationLimits;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\StorePermission;
use App\Errors\RequestConflictException;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\Store;
use App\Models\User;
use App\Models\Wallet;
use App\Types\LedgerPostingLine;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class EloquentWalletLedgerRepository implements WalletLedgerRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access) {}

    public function provisionWallet(string $storeId, string $currency): Wallet
    {
        $this->validateCurrency($currency);

        return DB::transaction(function () use ($storeId, $currency): Wallet {
            Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();
            $wallet = Wallet::query()->firstOrCreate(['store_id' => $storeId, 'currency' => $currency]);
            foreach (LedgerAccountType::cases() as $type) {
                if ($type->belongsToStore()) {
                    LedgerAccount::query()->firstOrCreate(['wallet_id' => $wallet->id, 'type' => $type->value],
                        ['currency' => $currency]);
                }
            }

            return $wallet->load('accounts');
        });
    }

    public function platformAccount(LedgerAccountType $type, string $currency): LedgerAccount
    {
        $this->validateCurrency($currency);
        if ($type->belongsToStore()) {
            throw new InvalidArgumentException('A store account requires a wallet.');
        }

        return DB::transaction(function () use ($type, $currency): LedgerAccount {
            $this->lockKey('platform:'.$currency.':'.$type->value);

            return LedgerAccount::query()->firstOrCreate(['wallet_id' => null, 'type' => $type->value, 'currency' => $currency]);
        });
    }

    public function post(string $reference, string $idempotencyKey, array $lines, ?string $reversesTransactionId): LedgerTransaction
    {
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 160) {
            throw new InvalidArgumentException('A bounded idempotency key is required.');
        }
        [$currency, $fingerprint] = $this->validateLines($reference, $lines, $reversesTransactionId);
        $key = hash('sha256', $idempotencyKey);

        return DB::transaction(function () use ($reference, $key, $fingerprint, $currency, $lines, $reversesTransactionId): LedgerTransaction {
            $this->lockKey('ledger-reference:'.$reference);
            $this->lockKey('ledger-key:'.$key);
            $existing = LedgerTransaction::query()->where('idempotency_key', $key)->first();
            if ($existing !== null) {
                if (! hash_equals($existing->fingerprint, $fingerprint)) {
                    throw new RequestConflictException();
                }

                return $existing;
            }
            if (LedgerTransaction::query()->where('reference', $reference)->exists()) {
                throw new RequestConflictException();
            }
            $accountIds = array_values(array_unique(array_map(fn (LedgerPostingLine $line) => $line->accountId, $lines)));
            $accounts = LedgerAccount::query()->whereIn('id', $accountIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($accounts->count() !== count($accountIds) || $accounts->contains(fn ($account) => $account->currency !== $currency)) {
                throw new InvalidArgumentException('Ledger accounts must exist in the transaction currency.');
            }
            if ($reversesTransactionId !== null) {
                $this->validateReversal($reversesTransactionId, $currency, $lines);
            }
            $transaction = LedgerTransaction::query()->create(['reference' => $reference, 'idempotency_key' => $key,
                'fingerprint' => $fingerprint, 'currency' => $currency, 'reverses_transaction_id' => $reversesTransactionId]);
            foreach ($lines as $line) {
                LedgerEntry::query()->create(['transaction_id' => $transaction->id, 'account_id' => $line->accountId,
                    'currency' => $currency, 'side' => $line->side, 'amount_minor' => $line->amount->amountInMinorUnits]);
            }
            $this->validateProtectedBalances($accounts->values()->all());
            $transaction->fill(['posted_at' => now()])->save();

            return $transaction;
        });
    }

    public function balances(User $user, string $storeId, string $currency): array
    {
        $this->validateCurrency($currency);
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::FinanceView);
        $wallet = Wallet::query()->where('store_id', $storeId)->where('currency', $currency)->first();
        $balance = fn (LedgerAccountType $type): int => $wallet === null ? 0 : $this->balance(
            LedgerAccount::query()->where('wallet_id', $wallet->id)->where('type', $type->value)->value('id'),
        );

        return ['currency' => $currency, 'locked' => $balance(LedgerAccountType::StoreLocked),
            'withdrawable' => $balance(LedgerAccountType::StoreWithdrawable),
            'pendingWithdrawals' => $balance(LedgerAccountType::StoreWithdrawalPending)];
    }

    public function history(User $user, string $storeId, int $perPage): CursorPaginator
    {
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::FinanceView);
        $accountIds = LedgerAccount::query()->whereIn('wallet_id', Wallet::query()->where('store_id', $storeId)->select('id'))->select('id');

        return LedgerEntry::query()->whereIn('account_id', $accountIds)->with(['transaction', 'account'])
            ->orderByDesc('id')->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    private function validateLines(string $reference, array $lines, ?string $reversal): array
    {
        if ($reference === '' || strlen($reference) > 160 || count($lines) < 2) {
            throw new InvalidArgumentException('A reference and at least two ledger lines are required.');
        }
        $currency = null;
        $net = 0;
        $payload = [];
        foreach ($lines as $line) {
            if (! $line instanceof LedgerPostingLine) {
                throw new InvalidArgumentException('Invalid ledger line.');
            }
            $currency ??= $line->amount->currencyCode;
            if ($currency !== $line->amount->currencyCode) {
                throw new InvalidArgumentException('Ledger currencies must match.');
            }
            $amount = $line->amount->amountInMinorUnits;
            $delta = $line->side === LedgerEntrySide::Credit ? $amount : -$amount;
            if (($delta > 0 && $net > PHP_INT_MAX - $delta) || ($delta < 0 && $net < PHP_INT_MIN - $delta)) {
                throw new InvalidArgumentException('Ledger amount exceeds the supported range.');
            }
            $net += $delta;
            $payload[] = [$line->accountId, $line->side->value, $amount];
        }
        if ($net !== 0 || $currency === null) {
            throw new InvalidArgumentException('Ledger postings must balance.');
        }
        $this->validateCurrency($currency);

        return [$currency, hash('sha256', json_encode([$reference, $currency, $reversal, $payload], JSON_THROW_ON_ERROR))];
    }

    private function validateReversal(string $id, string $currency, array $lines): void
    {
        $original = LedgerTransaction::query()->whereKey($id)->where('currency', $currency)->whereNotNull('posted_at')->firstOrFail();
        if (LedgerTransaction::query()->where('reverses_transaction_id', $id)->exists()) {
            throw new RequestConflictException();
        }
        $expected = LedgerEntry::query()->where('transaction_id', $original->id)->get()
            ->map(fn ($entry) => [$entry->account_id, $entry->side === LedgerEntrySide::Credit ? 'debit' : 'credit', $entry->amount_minor])->all();
        $actual = array_map(fn ($line) => [$line->accountId, $line->side->value, $line->amount->amountInMinorUnits], $lines);
        sort($expected);
        sort($actual);
        if ($expected !== $actual) {
            throw new InvalidArgumentException('A reversal must exactly reverse the original entries.');
        }
    }

    private function validateProtectedBalances(array $accounts): void
    {
        foreach ($accounts as $account) {
            if ($account->type->requiresNonNegativeBalance() && $this->balance($account->id) < 0) {
                throw new RequestConflictException();
            }
        }
    }

    private function balance(?string $accountId): int
    {
        if ($accountId === null) {
            return 0;
        }

        return (int) LedgerEntry::query()->where('account_id', $accountId)
            ->selectRaw("coalesce(sum(case when side = 'credit' then amount_minor else -amount_minor end), 0) as balance")
            ->value('balance');
    }

    private function validateCurrency(string $currency): void
    {
        if (! array_key_exists($currency, BachsProtocolConstants::MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY)) {
            throw new InvalidArgumentException('Unsupported ledger currency.');
        }
    }

    private function lockKey(string $key): void
    {
        DB::select('select pg_advisory_xact_lock(hashtextextended(?, 0))', [$key]);
    }
}
