<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\LedgerLimits;
use App\Dtos\Payments\LedgerLine;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionType;
use App\Errors\LedgerPostingException;
use App\Interfaces\LedgerRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseLedgerRepository implements LedgerRepositoryInterface
{
    public function postLedgerTransaction(string $storeId, string $reference, string $idempotencyKey, LedgerTransactionType $type, array $lines): string
    {
        return DB::transaction(function () use ($storeId, $reference, $idempotencyKey, $type, $lines): string {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $currency = $lines[0]->amount->currencyCode;
            $hash = hash('sha256', json_encode([$storeId, $reference, $type->value, array_map(
                static fn (LedgerLine $line): array => [$line->account->value, $line->direction->value, $line->amount->amountInMinorUnits, $line->amount->currencyCode],
                $lines,
            )], JSON_THROW_ON_ERROR));
            $id = (string) Str::uuid();
            $inserted = DB::table('ledger_transactions')->insertOrIgnore(['id' => $id, 'store_id' => $storeId,
                'reference' => $reference, 'idempotency_key' => $idempotencyKey, 'request_hash' => $hash,
                'type' => $type->value, 'currency' => $currency, 'created_at' => now()]);
            if ($inserted === 0) {
                $existing = DB::table('ledger_transactions')->where('idempotency_key', $idempotencyKey)->first();
                if ($existing === null || ! hash_equals($existing->request_hash, $hash)) {
                    throw new LedgerPostingException;
                }

                return $existing->id;
            }

            $wallet = $this->getOrCreateWallet($storeId, $currency);
            foreach ($lines as $line) {
                $accountId = $this->getOrCreateAccount($wallet, $line->account, $currency);
                DB::table('ledger_entries')->insert(['id' => (string) Str::uuid(), 'transaction_id' => $id,
                    'account_id' => $accountId, 'direction' => $line->direction->value,
                    'amount_minor' => $line->amount->amountInMinorUnits, 'created_at' => now()]);
            }
            foreach (array_unique(array_map(static fn (LedgerLine $line): string => $line->account->value, $lines)) as $accountType) {
                $type = LedgerAccountType::from($accountType);
                if ($type->isStoreLiability() && $this->accountBalance($wallet->id, $type) < 0) {
                    throw new LedgerPostingException;
                }
            }

            return $id;
        });
    }

    public function getStoreWallet(string $storeId): array
    {
        $wallets = DB::table('wallets')->where('store_id', $storeId)->orderBy('currency')->get();

        return $wallets->map(fn (object $wallet): array => [
            'id' => $wallet->id, 'currency' => $wallet->currency,
            'locked' => $this->accountBalance($wallet->id, LedgerAccountType::StoreLocked),
            'withdrawable' => $this->accountBalance($wallet->id, LedgerAccountType::StoreWithdrawable),
            'withdrawalPending' => $this->accountBalance($wallet->id, LedgerAccountType::StoreWithdrawalPending),
        ])->all();
    }

    public function getStoreWalletHistory(string $storeId): array
    {
        $page = DB::table('ledger_transactions')->where('store_id', $storeId)->orderByDesc('created_at')
            ->orderByDesc('id')->paginate(LedgerLimits::HISTORY_PAGE_SIZE);

        return ['data' => array_map(static fn (object $transaction): array => [
            'id' => $transaction->id, 'reference' => $transaction->reference, 'type' => $transaction->type,
            'currency' => $transaction->currency, 'createdAt' => $transaction->created_at,
        ], $page->items()), 'meta' => ['currentPage' => $page->currentPage(),
            'lastPage' => $page->lastPage(), 'total' => $page->total()]];
    }

    private function getOrCreateWallet(string $storeId, string $currency): object
    {
        $wallet = DB::table('wallets')->where('store_id', $storeId)->where('currency', $currency)->first();
        if ($wallet !== null) {
            return $wallet;
        }
        $id = (string) Str::uuid();
        DB::table('wallets')->insert(['id' => $id, 'store_id' => $storeId, 'currency' => $currency,
            'created_at' => now(), 'updated_at' => now()]);

        return (object) ['id' => $id];
    }

    private function getOrCreateAccount(object $wallet, LedgerAccountType $type, string $currency): string
    {
        $walletId = $type->isPlatformAccount() ? null : $wallet->id;
        $key = ($walletId ?? 'platform').':'.$currency.':'.$type->value;
        DB::table('ledger_accounts')->insertOrIgnore(['id' => (string) Str::uuid(), 'account_key' => $key,
            'wallet_id' => $walletId, 'type' => $type->value, 'currency' => $currency, 'created_at' => now()]);

        return DB::table('ledger_accounts')->where('account_key', $key)->value('id');
    }

    private function accountBalance(string $walletId, LedgerAccountType $type): int
    {
        $totals = DB::table('ledger_entries')->join('ledger_accounts', 'ledger_accounts.id', '=', 'ledger_entries.account_id')
            ->where('ledger_accounts.wallet_id', $walletId)->where('ledger_accounts.type', $type->value)
            ->groupBy('ledger_entries.direction')->selectRaw('ledger_entries.direction, SUM(ledger_entries.amount_minor) AS total')->pluck('total', 'direction');

        return (int) ($totals[LedgerEntryDirection::Credit->value] ?? 0) - (int) ($totals[LedgerEntryDirection::Debit->value] ?? 0);
    }
}
