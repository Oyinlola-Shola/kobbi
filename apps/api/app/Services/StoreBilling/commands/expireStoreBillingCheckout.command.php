<?php

declare(strict_types=1);

namespace App\Services\StoreBilling\Commands;

use App\Apis\Bachs\BachsAmountConverter;
use App\Errors\RequestConflictException;
use App\Interfaces\StoreOpeningPaymentRepositoryInterface;
use App\Interfaces\StoreSubscriptionProviderInterface;
use App\Interfaces\StoreSubscriptionRepositoryInterface;

final readonly class ExpireStoreBillingCheckoutCommand
{
    public function __construct(private StoreOpeningPaymentRepositoryInterface $openings,
        private StoreSubscriptionRepositoryInterface $subscriptions, private StoreSubscriptionProviderInterface $provider,
        private BachsAmountConverter $amounts) {}

    public function expireStoreBillingCheckout(string $reference): bool
    {
        $opening = $this->openings->checkout($reference);
        $subscription = $this->subscriptions->checkout($reference);
        $payment = $opening ?? $subscription;
        if ($payment === null) {
            return false;
        }
        $session = $this->provider->checkout($reference);
        $charge = $session['charge'] ?? null;
        if (($session['checkout_id'] ?? null) !== $reference || ($session['status'] ?? null) !== 'expired'
            || ! in_array($session['payment_status'] ?? null, [null, 'failed', 'canceled'], true)
            || ($charge !== null && ! in_array($charge['status'] ?? null, ['expired', 'cancelled', 'failed'], true))) {
            return true;
        }
        $amount = $this->amounts->convertBachsAmountToMoney($session['amount'] ?? null, $session['currency'] ?? null);
        if ($amount->amountInMinorUnits !== (int) $payment->amount_minor || $amount->currencyCode !== $payment->currency
            || ($opening !== null && ($session['reference'] ?? null) !== $opening->id)) {
            throw new RequestConflictException();
        }
        if ($opening !== null) {
            $this->openings->expireCheckout($opening->id);
        } else {
            $this->subscriptions->expireCheckout($subscription->id);
        }

        return true;
    }
}
