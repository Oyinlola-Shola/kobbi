<?php

declare(strict_types=1);

namespace App\Services\Withdrawals\Commands;

use App\Configs\WithdrawalConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Dtos\Payouts\ConnectedAccountPayoutData;
use App\Dtos\Payouts\VerifiedPayout;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\WithdrawalStatus;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\PayoutProviderInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Interfaces\WithdrawalRepositoryInterface;
use App\Models\StoreWithdrawal;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use App\Utils\ConnectedAccountSafety;
use Throwable;

final readonly class ProcessStoreWithdrawalCommand
{
    public function __construct(private WithdrawalRepositoryInterface $withdrawals, private WithdrawalConfiguration $configuration,
        private PayoutProviderInterface $provider, private ConnectedAccountProviderInterface $accounts,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post) {}

    public function processStoreWithdrawal(string $id): void
    {
        $withdrawal = $this->withdrawals->transaction(fn () => $this->withdrawals->lock($id));
        if ($withdrawal->status === WithdrawalStatus::Requested) {
            if (! $this->configuration->enabled() || ! $this->canSubmit($withdrawal)) {
                return;
            }
            $claimed = $this->withdrawals->transaction(function () use ($id): ?StoreWithdrawal {
                $current = $this->withdrawals->lock($id);
                if ($current->status !== WithdrawalStatus::Requested) {
                    return null;
                }
                $this->withdrawals->update($current, ['status' => WithdrawalStatus::Submitting]);

                return $current;
            });
            if ($claimed === null) {
                return;
            }
            try {
                $payout = $this->provider->createConnectedAccountPayout(new ConnectedAccountPayoutData(
                    $claimed->reference, $claimed->account_reference, $claimed->destination_reference,
                    Money::fromMinorUnits($claimed->amount_minor, $claimed->currency), 'Kobbi payout',
                ));
                $this->setSubmission($id, WithdrawalStatus::Processing, $payout->providerPayoutReference);
            } catch (Throwable) {
                $this->setSubmission($id, WithdrawalStatus::Uncertain, null);
            }

            return;
        }
        if (! in_array($withdrawal->status, [WithdrawalStatus::Submitting, WithdrawalStatus::Processing, WithdrawalStatus::Uncertain], true)) {
            return;
        }
        $payout = $this->provider->findPayout($withdrawal->account_reference, $withdrawal->reference);
        if ($payout !== null) {
            $this->reconcile($id, $payout);
        }
    }

    private function canSubmit(StoreWithdrawal $withdrawal): bool
    {
        $account = $this->accounts->getStoreAccountStatus($withdrawal->account_reference);
        $schedule = $this->accounts->getStorePayoutSchedule($withdrawal->account_reference);
        $destination = $this->provider->destination($withdrawal->account_reference, $withdrawal->destination_reference);

        return ConnectedAccountSafety::hasRequiredControls($account, $withdrawal->account_reference)
            && data_get($account, 'capabilities.payouts.status') === BachsProtocolConstants::ACTIVE_CAPABILITY_STATUS
            && data_get($schedule, 'schedule_by_currency.'.$withdrawal->currency.'.interval') === BachsProtocolConstants::MANUAL_PAYOUT_INTERVAL
            && $destination->usable && $destination->currency === $withdrawal->currency;
    }

    private function setSubmission(string $id, WithdrawalStatus $status, ?string $reference): void
    {
        $this->withdrawals->transaction(function () use ($id, $status, $reference): void {
            $current = $this->withdrawals->lock($id);
            if ($current->status === WithdrawalStatus::Submitting) {
                $this->withdrawals->update($current, ['status' => $status, 'provider_reference' => $reference]);
            }
        });
    }

    private function reconcile(string $id, VerifiedPayout $payout): void
    {
        $this->withdrawals->transaction(function () use ($id, $payout): void {
            $current = $this->withdrawals->lock($id);
            if (! in_array($current->status, [WithdrawalStatus::Submitting, WithdrawalStatus::Processing, WithdrawalStatus::Uncertain], true)) {
                return;
            }
            if ($payout->reference !== $current->reference || $payout->destination !== $current->destination_reference
                || ($current->provider_reference !== null && $payout->id !== $current->provider_reference)
                || ! $payout->amount->equals(Money::fromMinorUnits($current->amount_minor, $current->currency))) {
                $this->withdrawals->update($current, ['status' => WithdrawalStatus::Review]);

                return;
            }
            if (in_array($payout->status, ['pending', 'processing'], true)) {
                $this->withdrawals->update($current, ['status' => WithdrawalStatus::Processing, 'provider_reference' => $payout->id]);

                return;
            }
            if ($payout->status === 'failed') {
                $original = $current->reservation_transaction_id;
                $accounts = $this->wallets->provisionWallet($current->store_id, $current->currency)->accounts->keyBy(fn ($account) => $account->type->value);
                $amount = Money::fromMinorUnits($current->reserved_minor, $current->currency);
                $transaction = $this->post->postLedgerTransaction('withdrawal-reverse:'.$id, 'withdrawal-reverse:'.$id, [
                    new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawalPending->value]->id, LedgerEntrySide::Debit, $amount),
                    new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawable->value]->id, LedgerEntrySide::Credit, $amount),
                ], $original);

                $this->withdrawals->update($current, ['status' => WithdrawalStatus::Reversed, 'provider_reference' => $payout->id,
                    'settlement_transaction_id' => $transaction->id]);

                return;
            }
            $this->complete($current, $payout);
        });
    }

    private function complete(StoreWithdrawal $current, VerifiedPayout $payout): void
    {
        $fee = $payout->fee;
        $total = $payout->totalDebited;
        if ($current->fee_collector === 'platform') {
            $this->completePlatformFee($current, $payout);

            return;
        }
        if ($payout->status !== 'completed' || $fee === null || $total === null || $fee->currencyCode !== $current->currency
            || $total->currencyCode !== $current->currency || $fee->amountInMinorUnits < 0
            || $total->amountInMinorUnits !== $current->amount_minor + $fee->amountInMinorUnits
            || $total->amountInMinorUnits > $current->reserved_minor) {
            $this->withdrawals->update($current, ['status' => WithdrawalStatus::Review, 'provider_reference' => $payout->id]);

            return;
        }
        $accounts = $this->wallets->provisionWallet($current->store_id, $current->currency)->accounts->keyBy(fn ($account) => $account->type->value);
        $pending = $accounts[LedgerAccountType::StoreWithdrawalPending->value]->id;
        $clearing = $accounts[LedgerAccountType::ProviderClearing->value]->id;
        $available = $accounts[LedgerAccountType::StoreWithdrawable->value]->id;
        $lines = [
            new LedgerPostingLine($pending, LedgerEntrySide::Debit, Money::fromMinorUnits($current->reserved_minor, $current->currency)),
            new LedgerPostingLine($clearing, LedgerEntrySide::Credit, $total),
        ];
        $unused = $current->reserved_minor - $total->amountInMinorUnits;
        if ($unused > 0) {
            $lines[] = new LedgerPostingLine($available, LedgerEntrySide::Credit, Money::fromMinorUnits($unused, $current->currency));
        }
        $transaction = $this->post->postLedgerTransaction('withdrawal-complete:'.$current->id, 'withdrawal-complete:'.$current->id, $lines);
        $this->withdrawals->update($current, ['status' => WithdrawalStatus::Completed, 'provider_reference' => $payout->id,
            'fee_minor' => $fee->amountInMinorUnits, 'settlement_transaction_id' => $transaction->id]);
    }
    private function completePlatformFee(StoreWithdrawal $current, VerifiedPayout $payout): void
    {
        $fee = $payout->fee;
        $total = $payout->totalDebited;
        $amount = Money::fromMinorUnits($current->amount_minor, $current->currency);
        if ($payout->status !== 'completed' || $fee === null || $total === null
            || $fee->currencyCode !== $current->currency || $total->currencyCode !== $current->currency
            || $fee->amountInMinorUnits < 0 || $current->reserved_minor !== $current->amount_minor
            || ! in_array($total->amountInMinorUnits, [$current->amount_minor, $current->amount_minor + $fee->amountInMinorUnits], true)) {
            $this->withdrawals->update($current, ['status' => WithdrawalStatus::Review, 'provider_reference' => $payout->id]);

            return;
        }
        $accounts = $this->wallets->provisionWallet($current->store_id, $current->currency)->accounts
            ->keyBy(fn ($account) => $account->type->value);
        $lines = [
            new LedgerPostingLine($accounts[LedgerAccountType::StoreWithdrawalPending->value]->id, LedgerEntrySide::Debit, $amount),
            new LedgerPostingLine($accounts[LedgerAccountType::ProviderClearing->value]->id, LedgerEntrySide::Credit, $amount),
        ];
        if ($fee->amountInMinorUnits > 0) {
            $expense = $this->wallets->platformAccount(LedgerAccountType::PlatformProcessingFees, $current->currency)->id;
            $lines[] = new LedgerPostingLine($expense, LedgerEntrySide::Debit, $fee);
            $lines[] = new LedgerPostingLine($accounts[LedgerAccountType::ProviderClearing->value]->id, LedgerEntrySide::Credit, $fee);
        }
        $transaction = $this->post->postLedgerTransaction('withdrawal-complete:'.$current->id, 'withdrawal-complete:'.$current->id, $lines);
        $this->withdrawals->update($current, ['status' => WithdrawalStatus::Completed, 'provider_reference' => $payout->id,
            'fee_minor' => $fee->amountInMinorUnits, 'settlement_transaction_id' => $transaction->id]);
    }

}
