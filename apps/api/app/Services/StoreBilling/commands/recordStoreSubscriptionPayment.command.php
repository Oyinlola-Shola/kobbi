<?php

declare(strict_types=1);

namespace App\Services\StoreBilling\Commands;

use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\ProcessingFeePayer;
use App\Errors\RequestConflictException;
use App\Interfaces\StoreSubscriptionRepositoryInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;

final readonly class RecordStoreSubscriptionPaymentCommand
{
    public function __construct(private StoreSubscriptionRepositoryInterface $subscriptions,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post) {}

    public function recordStoreSubscriptionPayment(VerifiedPaymentTransaction $payment): bool
    {
        $subscription = $this->subscriptions->byProviderReference($payment->subscriptionReference);
        $fee = $payment->providerProcessingFee;
        if ($subscription === null || ! $payment->paymentSucceeded || ! $payment->isSettled()
            || $payment->processingFeePaidBy !== ProcessingFeePayer::KobbiPlatform || $fee === null
            || $payment->amountCharged->currencyCode !== $subscription->currency
            || $payment->amountCharged->amountInMinorUnits !== (int) $subscription->amount_minor
            || ! $payment->amountPaid->equals($payment->amountCharged) || $fee->currencyCode !== $subscription->currency
            || $fee->amountInMinorUnits < 0) {
            throw new RequestConflictException();
        }
        $amount = $payment->amountCharged;

        return $this->subscriptions->recordPayment($subscription->id, $payment->providerPaymentReference,
            $amount->amountInMinorUnits, $fee->amountInMinorUnits, $amount->currencyCode, function () use ($payment, $amount, $fee): string {
                $clearing = $this->wallets->platformAccount(LedgerAccountType::PlatformBillingClearing, $amount->currencyCode);
                $revenue = $this->wallets->platformAccount(LedgerAccountType::PlatformStoreBillingRevenue, $amount->currencyCode);
                $lines = [new LedgerPostingLine($clearing->id, LedgerEntrySide::Debit, $amount),
                    new LedgerPostingLine($revenue->id, LedgerEntrySide::Credit, $amount)];
                if ($fee->amountInMinorUnits > 0) {
                    $expense = $this->wallets->platformAccount(LedgerAccountType::PlatformProcessingFees, $amount->currencyCode);
                    $lines[] = new LedgerPostingLine($expense->id, LedgerEntrySide::Debit, $fee);
                    $lines[] = new LedgerPostingLine($clearing->id, LedgerEntrySide::Credit, $fee);
                }
                $reference = 'store-subscription-payment:'.$payment->providerPaymentReference;

                return $this->post->postLedgerTransaction($reference, $reference, $lines)->id;
            });
    }
}
