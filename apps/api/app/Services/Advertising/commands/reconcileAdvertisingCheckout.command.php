<?php

declare(strict_types=1);

namespace App\Services\Advertising\Commands;

use App\Apis\Bachs\BachsAmountConverter;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\ProcessingFeePayer;
use App\Interfaces\AdvertisingCheckoutRepositoryInterface;
use App\Interfaces\AdvertisingPlacementRepositoryInterface;
use App\Interfaces\StoreBillingProviderInterface;
use App\Interfaces\StoreSubscriptionProviderInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;

final readonly class ReconcileAdvertisingCheckoutCommand
{
    public function __construct(private AdvertisingCheckoutRepositoryInterface $checkouts,
        private AdvertisingPlacementRepositoryInterface $placements, private StoreBillingProviderInterface $provider,
        private StoreSubscriptionProviderInterface $sessions, private BachsAmountConverter $amounts,
        private WalletLedgerRepositoryInterface $wallets, private PostLedgerTransactionCommand $post) {}

    public function reconcileAdvertisingCheckout(object $checkout): bool
    {
        $amount = Money::fromMinorUnits((int) $checkout->amount_minor, $checkout->currency);
        $verified = $this->provider->verifyPlatformPayment($checkout->checkout_reference, $checkout->id, $amount);
        if ($verified === null) {
            $this->expireIfVerified($checkout, $amount);

            return false;
        }
        $fee = $verified->providerProcessingFee;
        if (! $verified->isSettled() || $verified->processingFeePaidBy !== ProcessingFeePayer::KobbiPlatform
            || $fee === null || $fee->currencyCode !== $amount->currencyCode || $fee->isNegative()) {
            return false;
        }
        $this->checkouts->complete($checkout->id, $verified->providerPaymentReference, function ($current) use ($amount, $fee): void {
            $campaign = $this->placements->lockCampaign($current->campaign_id);
            $accounts = $this->wallets->provisionWallet($campaign->store_id, $amount->currencyCode)->accounts->keyBy(fn ($a) => $a->type->value);
            $clearing = $this->wallets->platformAccount(LedgerAccountType::PlatformBillingClearing, $amount->currencyCode);
            $lines = [new LedgerPostingLine($clearing->id, LedgerEntrySide::Debit, $amount),
                new LedgerPostingLine($accounts[LedgerAccountType::AdvertisingPrepaid->value]->id, LedgerEntrySide::Credit, $amount)];
            if ($fee->amountInMinorUnits > 0) {
                $expense = $this->wallets->platformAccount(LedgerAccountType::PlatformProcessingFees, $amount->currencyCode);
                $lines[] = new LedgerPostingLine($expense->id, LedgerEntrySide::Debit, $fee);
                $lines[] = new LedgerPostingLine($clearing->id, LedgerEntrySide::Credit, $fee);
            }
            $reference = 'advertising-checkout:'.$current->id;
            $transaction = $this->post->postLedgerTransaction($reference, $reference, $lines);
            $this->placements->recordFunding($campaign, hash('sha256', $reference), $amount->amountInMinorUnits, $transaction->id);
        });

        return true;
    }

    private function expireIfVerified(object $checkout, Money $amount): void
    {
        $session = $this->sessions->checkout($checkout->checkout_reference);
        $charge = $session['charge'] ?? null;
        if (($session['checkout_id'] ?? null) !== $checkout->checkout_reference || ($session['reference'] ?? null) !== $checkout->id
            || ($session['status'] ?? null) !== 'expired' || ! in_array($session['payment_status'] ?? null, [null, 'failed', 'canceled'], true)
            || ($charge !== null && ! in_array($charge['status'] ?? null, ['expired', 'cancelled', 'failed'], true))) {
            return;
        }
        if ($this->amounts->convertBachsAmountToMoney($session['amount'] ?? null, $session['currency'] ?? null)->equals($amount)) {
            $this->checkouts->expire($checkout->id);
        }
    }
}
