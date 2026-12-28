<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Dtos\FundsTransfers\StoreFundsTransferData;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Enums\FeeRecoveryStatus;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\OrderStatus;
use App\Enums\ProcessingFeePayer;
use App\Enums\PaymentCollectionModel;
use App\Errors\PaymentProviderFundsNotYetSettledException;
use App\Interfaces\FundsTransferProviderInterface;
use App\Interfaces\PaymentFeeRecoveryRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\PaymentSettlementRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\MarketplaceOrder;
use App\Models\MarketplacePayment;
use App\Services\Payments\FinalizeVerifiedPayment;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Illuminate\Contracts\Config\Repository;
use Throwable;

final readonly class ReconcilePaymentFeeCommand
{
    public function __construct(private PaymentFeeRecoveryRepositoryInterface $fees, private PaymentSettlementRepositoryInterface $settlement,
        private PaymentProviderInterface $payments, private FundsTransferProviderInterface $transfers,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post,
        private FinalizeVerifiedPayment $verification, private Repository $config) {}

    public function reconcilePaymentFee(string $orderId, string $paymentId): void
    {
        $payment = $this->fees->transaction(fn () => $this->settlement->lockPayment($paymentId));
        if ($payment->charge_reference === null) {
            return;
        }
        $verified = $this->payments->verifyPaymentTransaction($payment->collection_model === PaymentCollectionModel::PlatformEscrow ? null : $payment->account_reference, $payment->charge_reference);
        $recovery = $this->fees->transaction(fn () => $this->prepare($orderId, $paymentId, $verified));
        if ($recovery === null) {
            return;
        }
        if ($recovery->status === FeeRecoveryStatus::Ready->value) {
            $claimed = $this->fees->transaction(function () use ($paymentId): bool {
                $current = $this->fees->recovery($paymentId);
                if ($current?->status !== FeeRecoveryStatus::Ready->value) {
                    return false;
                }
                $this->fees->updateRecovery($current->id, FeeRecoveryStatus::Submitting);

                return true;
            });
            if ($claimed) {
                $this->submit($payment, $recovery);
            }

            return;
        }
        if (! in_array($recovery->status, [FeeRecoveryStatus::Submitting->value, FeeRecoveryStatus::Uncertain->value], true)) {
            return;
        }
        $transfer = $this->transfers->findTransferForAccount($payment->account_reference, $recovery->reference);
        if ($transfer === null) {
            return;
        }
        $platform = $this->config->get('payments.providers.bachs.platform_account_reference');
        $this->fees->transaction(function () use ($orderId, $paymentId, $transfer, $platform): void {
            $order = $this->settlement->lockOrder($orderId);
            $escrow = $this->fees->lockEscrow($paymentId);
            $payment = $this->settlement->lockPayment($paymentId);
            $current = $this->fees->recovery($paymentId);
            if ($escrow === null || $escrow->fee_settled_at !== null || $current === null
                || ! in_array($current->status, [FeeRecoveryStatus::Submitting->value, FeeRecoveryStatus::Uncertain->value], true)) {
                return;
            }
            $amount = Money::fromMinorUnits((int) $current->amount_minor, $order->currency);
            if ($transfer->source !== $payment->account_reference || $transfer->destination !== $platform
                || ! $transfer->amount->equals($amount) || $transfer->reference !== $current->reference) {
                $this->fees->updateRecovery($current->id, FeeRecoveryStatus::Review, $transfer->id);

                return;
            }
            if ($transfer->status !== 'paid') {
                return;
            }
            $accounts = $this->accounts($order);
            $advance = $this->wallets->platformAccount(LedgerAccountType::PlatformFeeAdvances, $order->currency)->id;
            $transaction = $this->post->postLedgerTransaction('fee-recovery:'.$paymentId, 'fee-recovery:'.$paymentId, [
                new LedgerPostingLine($accounts[LedgerAccountType::ProviderClearing->value]->id, LedgerEntrySide::Debit, $amount),
                new LedgerPostingLine($advance, LedgerEntrySide::Credit, $amount),
                new LedgerPostingLine($this->holdingAccount($order, $accounts), LedgerEntrySide::Debit, $amount),
                new LedgerPostingLine($accounts[LedgerAccountType::StoreProcessingFees->value]->id, LedgerEntrySide::Credit, $amount),
            ]);
            $this->fees->settleEscrow($escrow->id, (int) $escrow->locked_minor - $amount->amountInMinorUnits);
            $this->fees->updateRecovery($current->id, FeeRecoveryStatus::Completed, $transfer->id, $transaction->id);
        });
    }

    private function prepare(string $orderId, string $paymentId, VerifiedPaymentTransaction $verified): ?object
    {
        $order = $this->settlement->lockOrder($orderId);
        $escrow = $this->fees->lockEscrow($paymentId);
        $payment = $this->settlement->lockPayment($paymentId);
        if ($escrow === null || $escrow->fee_settled_at !== null || $escrow->status !== 'held'
            || $payment->order_id !== $orderId || $payment->charge_reference !== $verified->providerPaymentReference
            || ! $this->verification->matches($order, $payment, $verified)) {
            return null;
        }
        $existing = $this->fees->recovery($paymentId);
        if ($existing !== null) {
            return $existing;
        }
        $fee = $verified->providerProcessingFee;
        if ($fee === null || $verified->processingFeePaidBy === null || $fee->currencyCode !== $order->currency
            || $fee->amountInMinorUnits < 0 || $fee->amountInMinorUnits > (int) $escrow->locked_minor) {
            return null;
        }
        if ($payment->collection_model === PaymentCollectionModel::PlatformEscrow) {
            if ($fee->amountInMinorUnits > 0) {
                $expense = $this->wallets->platformAccount(LedgerAccountType::PlatformProcessingFees, $order->currency)->id;
                $clearing = $this->accounts($order)[LedgerAccountType::ProviderClearing->value]->id;
                $this->post->postLedgerTransaction('platform-payment-fee:'.$paymentId, 'platform-payment-fee:'.$paymentId, [
                    new LedgerPostingLine($expense, LedgerEntrySide::Debit, $fee),
                    new LedgerPostingLine($clearing, LedgerEntrySide::Credit, $fee),
                ]);
            }
            $this->fees->settleEscrow($escrow->id, (int) $escrow->locked_minor);

            return null;
        }
        $amount = $fee->amountInMinorUnits;
        if ($amount === 0) {
            $this->fees->settleEscrow($escrow->id, (int) $escrow->locked_minor);

            return null;
        }
        $accounts = $this->accounts($order);
        if ($verified->processingFeePaidBy === ProcessingFeePayer::StoreConnectedAccount) {
            $this->post->postLedgerTransaction('payment-fee:'.$paymentId, 'payment-fee:'.$paymentId, [
                new LedgerPostingLine($this->holdingAccount($order, $accounts), LedgerEntrySide::Debit, $fee),
                new LedgerPostingLine($accounts[LedgerAccountType::StoreProcessingFees->value]->id, LedgerEntrySide::Credit, $fee),
            ]);
            $this->fees->settleEscrow($escrow->id, (int) $escrow->locked_minor - $amount);

            return null;
        }
        $platform = $this->config->get('payments.providers.bachs.platform_account_reference');
        if (! is_string($platform) || $platform === '') {
            return null;
        }
        $advance = $this->wallets->platformAccount(LedgerAccountType::PlatformFeeAdvances, $order->currency)->id;
        $transaction = $this->post->postLedgerTransaction('fee-advance:'.$paymentId, 'fee-advance:'.$paymentId, [
            new LedgerPostingLine($advance, LedgerEntrySide::Debit, $fee),
            new LedgerPostingLine($accounts[LedgerAccountType::ProviderClearing->value]->id, LedgerEntrySide::Credit, $fee),
        ]);

        return $this->fees->createRecovery($paymentId, 'KOBBI-FEE-'.$paymentId, $amount, $order->currency, $transaction->id);
    }

    private function submit(MarketplacePayment $payment, object $recovery): void
    {
        try {
            $this->transfers->recoverFundsFromStoreToPlatform(new StoreFundsTransferData($recovery->reference,
                $payment->account_reference, Money::fromMinorUnits((int) $recovery->amount_minor, $recovery->currency),
                $recovery->reference, 'Kobbi processing fee'));
        } catch (PaymentProviderFundsNotYetSettledException) {
            $this->fees->transaction(function () use ($payment): void {
                $current = $this->fees->recovery($payment->id);
                if ($current?->status === FeeRecoveryStatus::Submitting->value) {
                    $this->fees->updateRecovery($current->id, FeeRecoveryStatus::Ready);
                }
            });
        } catch (Throwable) {
            $this->fees->transaction(function () use ($payment): void {
                $current = $this->fees->recovery($payment->id);
                if ($current?->status === FeeRecoveryStatus::Submitting->value) {
                    $this->fees->updateRecovery($current->id, FeeRecoveryStatus::Uncertain);
                }
            });
        }
    }

    private function accounts(MarketplaceOrder $order)
    {
        return $this->wallets->provisionWallet($order->store_id, $order->currency)->accounts->keyBy(fn ($account) => $account->type->value);
    }

    private function holdingAccount(MarketplaceOrder $order, $accounts): string
    {
        return $accounts[$order->status === OrderStatus::Disputed ? LedgerAccountType::DisputeHold->value : LedgerAccountType::StoreLocked->value]->id;
    }
}
