<?php

declare(strict_types=1);

namespace App\Services\StoreBilling\Commands;

use App\Configs\PaymentRedirectConfiguration;
use App\Configs\StoreBillingConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Errors\RequestConflictException;
use App\Interfaces\StoreSubscriptionProviderInterface;
use App\Interfaces\StoreSubscriptionRepositoryInterface;
use App\Models\User;
use App\Utils\SecureRedirectUrl;
use Illuminate\Support\Carbon;

final readonly class StartStoreSubscriptionCommand
{
    public function __construct(private StoreSubscriptionRepositoryInterface $subscriptions,
        private StoreSubscriptionProviderInterface $provider, private StoreBillingConfiguration $configuration,
        private PaymentRedirectConfiguration $redirects) {}

    public function startStoreSubscription(User $owner, string $storeId): object
    {
        $existing = $this->subscriptions->owned($owner, $storeId);
        $product = $this->configuration->subscriptionProduct();
        $amount = $this->configuration->subscriptionAmountMinor();
        if ($product === null || $amount <= 0) {
            throw new RequestConflictException();
        }
        $subscription = $existing ?? $this->subscriptions->claim($owner, $storeId, $product, $amount);
        if ($subscription->status !== 'initializing') {
            return $subscription;
        }
        if (Carbon::parse($subscription->created_at)->addHours(BachsProtocolConstants::IDEMPOTENCY_WINDOW_HOURS)->isPast()) {
            throw new RequestConflictException();
        }
        if (! $this->provider->verifyProduct($subscription->product_reference, (int) $subscription->amount_minor)) {
            throw new RequestConflictException();
        }
        $result = $this->provider->initialize($subscription->id, $storeId, $subscription->product_reference,
            $subscription->customer_email, $this->redirects->url('success'), $this->redirects->url('cancel'));

        return $this->subscriptions->saveCheckout($subscription->id, $result->providerCheckoutReference,
            SecureRedirectUrl::validate($result->paymentRedirectUrl));
    }
}
