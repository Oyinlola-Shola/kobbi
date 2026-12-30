<?php

declare(strict_types=1);

namespace App\Services\StoreBilling\Commands;

use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\ProcessingFeePayer;
use App\Interfaces\StoreBillingProviderInterface;
use App\Interfaces\StoreOpeningPaymentRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;

final readonly class CompleteStoreOpeningPaymentCommand
{
    public function __construct(private StoreOpeningPaymentRepositoryInterface $payments,
        private StoreBillingProviderInterface $provider, private WalletLedgerRepositoryInterface $wallets,
        private PostLedgerTransactionCommand $post) {}

    public function completeStoreOpeningPayment(string $id): bool
    {
        $payment = $this->payments->transaction(fn () => $this->payments->lock($id));
        if ($payment->status !== 'pending') {
            return false;
        }
        $amount = Money::fromMinorUnits((int) $payment->amount_minor, $payment->currency);
        $verified = $this->provider->verifyPlatformPayment($payment->checkout_reference, $id, $amount);
        if ($verified === null || ! $verified->isSettled() || $verified->processingFeePaidBy !== ProcessingFeePayer::KobbiPlatform
            || $verified->providerProcessingFee === null || $verified->providerProcessingFee->currencyCode !== $payment->currency
            || $verified->providerProcessingFee->amountInMinorUnits < 0) {
            return false;
        }

        return $this->payments->transaction(function () use ($id, $payment, $amount, $verified): bool {
            $current = $this->payments->lock($id);
            if ($current->status !== 'pending' || $current->checkout_reference !== $payment->checkout_reference) {
                return false;
            }
            $clearing = $this->wallets->platformAccount(LedgerAccountType::PlatformBillingClearing, $payment->currency);
            $revenue = $this->wallets->platformAccount(LedgerAccountType::PlatformStoreBillingRevenue, $payment->currency);
            $lines = [new LedgerPostingLine($clearing->id, LedgerEntrySide::Debit, $amount),
                new LedgerPostingLine($revenue->id, LedgerEntrySide::Credit, $amount)];
            $fee = $verified->providerProcessingFee;
            if ($fee->amountInMinorUnits > 0) {
                $expense = $this->wallets->platformAccount(LedgerAccountType::PlatformProcessingFees, $payment->currency);
                $lines[] = new LedgerPostingLine($expense->id, LedgerEntrySide::Debit, $fee);
                $lines[] = new LedgerPostingLine($clearing->id, LedgerEntrySide::Credit, $fee);
            }
            $reference = 'store-opening:'.$id;
            $transaction = $this->post->postLedgerTransaction($reference, $reference, $lines);
            $this->payments->complete($id, $verified->providerPaymentReference, $transaction->id);

            return true;
        });
    }
}
