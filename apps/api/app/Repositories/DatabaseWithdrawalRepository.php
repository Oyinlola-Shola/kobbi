<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Dtos\Payments\LedgerLine;
use App\Dtos\Payouts\CreatedPayout;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionType;
use App\Enums\WithdrawalStatus;
use App\Enums\ProviderPayoutStatus;
use App\Errors\IdempotencyConflictException;
use App\Errors\WithdrawalUnavailableException;
use App\Interfaces\LedgerRepositoryInterface;
use App\Interfaces\RiskHoldRepositoryInterface;
use App\Interfaces\WithdrawalRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class DatabaseWithdrawalRepository implements WithdrawalRepositoryInterface
{
    public function __construct(private LedgerRepositoryInterface $ledger, private PostLedgerTransactionCommand $postings, private RiskHoldRepositoryInterface $risk) {}

    public function getWithdrawalExecutionCandidates(?string $afterId): array
    {
        return DB::table('withdrawal_requests')->join('store_connected_accounts', 'store_connected_accounts.store_id', '=', 'withdrawal_requests.store_id')
            ->whereIn('withdrawal_requests.status', [WithdrawalStatus::Requested->value, WithdrawalStatus::Processing->value])
            ->where('store_connected_accounts.provisioning_status', \App\Enums\StoreAccountProvisioningStatus::Provisioned->value)
            ->when($afterId !== null, fn ($query) => $query->where('withdrawal_requests.id', '>', $afterId))
            ->orderBy('withdrawal_requests.id')->limit(100)->get(['withdrawal_requests.id', 'withdrawal_requests.store_id',
                'store_connected_accounts.provider_account_reference'])->all();
    }

    public function prepareWithdrawalExecution(string $storeId, string $id, string $account, int $feeReserve): bool
    {
        return DB::transaction(function () use ($storeId, $id, $account, $feeReserve): bool {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $withdrawal = DB::table('withdrawal_requests')->where('store_id', $storeId)->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($withdrawal->status === WithdrawalStatus::Processing->value) {
                return $withdrawal->provider_account_reference === $account;
            }
            if ($withdrawal->status !== WithdrawalStatus::Requested->value || $feeReserve <= 0
                || $feeReserve > 1_000_000_000_000 || $this->risk->hasAnyActiveStoreRiskHold($storeId)) {
                return false;
            }
            $wallet = collect($this->ledger->getStoreWallet($storeId))->firstWhere('currency', $withdrawal->currency);
            if (($wallet['withdrawable'] ?? 0) < $feeReserve) {
                return false;
            }
            $fee = Money::fromMinorUnits($feeReserve, $withdrawal->currency);
            $this->postings->postLedgerTransaction($storeId, 'withdrawal-fee-reserve-'.$id, 'withdrawal-fee-reserve-'.$id,
                LedgerTransactionType::WithdrawalRequested, [
                    new LedgerLine(LedgerAccountType::StoreWithdrawable, LedgerEntryDirection::Debit, $fee),
                    new LedgerLine(LedgerAccountType::StoreWithdrawalPending, LedgerEntryDirection::Credit, $fee),
                ]);
            DB::table('withdrawal_requests')->where('id', $id)->update(['status' => WithdrawalStatus::Processing->value,
                'reserved_fee_minor' => $feeReserve, 'provider_account_reference' => $account, 'updated_at' => now()]);

            return true;
        });
    }

    public function withWithdrawalExecutionLock(string $storeId, string $id, callable $operation): void
    {
        DB::transaction(function () use ($storeId, $id, $operation): void {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $withdrawal = DB::table('withdrawal_requests')->where('store_id', $storeId)->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($withdrawal->status === WithdrawalStatus::Processing->value) {
                $operation($withdrawal, $this->risk->hasAnyActiveStoreRiskHold($storeId));
            }
        });
    }

    public function recordWithdrawalExecution(string $storeId, string $id, CreatedPayout $payout): void
    {
        DB::transaction(function () use ($storeId, $id, $payout): void {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $withdrawal = DB::table('withdrawal_requests')->where('store_id', $storeId)->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($withdrawal->status !== WithdrawalStatus::Processing->value) {
                return;
            }
            if ($withdrawal->provider_payout_reference !== null && $withdrawal->provider_payout_reference !== $payout->providerPayoutReference) {
                throw new WithdrawalUnavailableException;
            }
            $fee = $payout->fee->amountInMinorUnits;
            $reserve = (int) $withdrawal->reserved_fee_minor;
            $updates = ['provider_payout_reference' => $payout->providerPayoutReference, 'actual_fee_minor' => $fee, 'updated_at' => now()];
            if ($payout->fee->currencyCode !== $withdrawal->currency || $fee < 0 || $fee > $reserve
                || ! in_array(ProviderPayoutStatus::tryFrom($payout->providerPayoutStatus), [ProviderPayoutStatus::Pending, ProviderPayoutStatus::Processing, ProviderPayoutStatus::Completed], true)) {
                $updates['status'] = WithdrawalStatus::ReviewRequired->value;
            } elseif ($payout->providerPayoutStatus === ProviderPayoutStatus::Completed->value) {
                $total = Money::fromMinorUnits((int) $withdrawal->amount_minor + $fee, $withdrawal->currency);
                $this->postings->postLedgerTransaction($storeId, 'withdrawal-complete-'.$id, 'withdrawal-complete-'.$id,
                    LedgerTransactionType::WithdrawalCompleted, [
                        new LedgerLine(LedgerAccountType::StoreWithdrawalPending, LedgerEntryDirection::Debit, $total),
                        new LedgerLine(LedgerAccountType::ProviderClearing, LedgerEntryDirection::Credit, $total),
                    ]);
                if ($reserve > $fee) {
                    $unused = Money::fromMinorUnits($reserve - $fee, $withdrawal->currency);
                    $this->postings->postLedgerTransaction($storeId, 'withdrawal-fee-release-'.$id, 'withdrawal-fee-release-'.$id,
                        LedgerTransactionType::WithdrawalFeeReserveReleased, [
                            new LedgerLine(LedgerAccountType::StoreWithdrawalPending, LedgerEntryDirection::Debit, $unused),
                            new LedgerLine(LedgerAccountType::StoreWithdrawable, LedgerEntryDirection::Credit, $unused),
                        ]);
                }
                $updates['status'] = WithdrawalStatus::Completed->value;
            }
            DB::table('withdrawal_requests')->where('id', $id)->update($updates);
        });
    }

    public function requestWithdrawal(string $storeId, string $userId, string $destination, int $amount, string $currency, string $keyHash, array $limits): array
    {
        return DB::transaction(function () use ($storeId, $userId, $destination, $amount, $currency, $keyHash, $limits): array {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $hash = hash('sha256', json_encode([$userId, $destination, $amount, $currency], JSON_THROW_ON_ERROR));
            $existing = DB::table('withdrawal_requests')->where('store_id', $storeId)->where('key_hash', $keyHash)->first();
            if ($existing !== null) {
                if (! hash_equals($existing->request_hash, $hash)) {
                    throw new IdempotencyConflictException;
                }

                return $this->response($existing);
            }
            if ($this->risk->hasAnyActiveStoreRiskHold($storeId)) {
                throw new WithdrawalUnavailableException;
            }
            $daily = (int) DB::table('withdrawal_requests')->where('store_id', $storeId)->where('currency', $currency)
                ->where('created_at', '>=', now()->startOfDay())->whereNotIn('status', [
                    WithdrawalStatus::Rejected->value, WithdrawalStatus::Reversed->value,
                ])->sum('amount_minor');
            $wallet = collect($this->ledger->getStoreWallet($storeId))->firstWhere('currency', $currency);
            if ($amount <= 0 || $amount > $limits[0] || $daily > $limits[1] - $amount || $amount > ($wallet['withdrawable'] ?? 0)) {
                throw new WithdrawalUnavailableException;
            }
            $id = (string) Str::uuid();
            $money = Money::fromMinorUnits($amount, $currency);
            $transaction = $this->postings->postLedgerTransaction($storeId, 'withdrawal-'.$id, 'withdrawal-'.$id,
                LedgerTransactionType::WithdrawalRequested, [
                    new LedgerLine(LedgerAccountType::StoreWithdrawable, LedgerEntryDirection::Debit, $money),
                    new LedgerLine(LedgerAccountType::StoreWithdrawalPending, LedgerEntryDirection::Credit, $money),
                ]);
            DB::table('withdrawal_requests')->insert(['id' => $id, 'store_id' => $storeId, 'requested_by' => $userId,
                'destination_reference' => $destination, 'amount_minor' => $amount, 'currency' => $currency,
                'status' => WithdrawalStatus::Requested->value, 'key_hash' => $keyHash, 'request_hash' => $hash,
                'ledger_transaction_id' => $transaction, 'created_at' => now(), 'updated_at' => now()]);
            $record = DB::table('withdrawal_requests')->where('id', $id)->firstOrFail();

            return $this->response($record);
        });
    }

    public function getStoreWithdrawals(string $storeId): array
    {
        return DB::table('withdrawal_requests')->where('store_id', $storeId)->orderByDesc('created_at')->limit(100)
            ->get()->map(fn (object $record): array => $this->response($record))->all();
    }

    private function response(object $record): array
    {
        return ['id' => $record->id, 'status' => $record->status, 'amount' => ['amountMinor' => (int) $record->amount_minor,
            'currency' => $record->currency], 'createdAt' => $record->created_at];
    }
}
