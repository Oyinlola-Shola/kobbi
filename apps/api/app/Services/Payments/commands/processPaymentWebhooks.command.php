<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Constants\MaintenanceLimits;
use App\Enums\PaymentCollectionModel;
use App\Configs\PaymentConfiguration;
use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\AdvertisingCheckoutRepositoryInterface;
use App\Interfaces\StoreOpeningPaymentRepositoryInterface;
use App\Interfaces\StoreSubscriptionRepositoryInterface;
use App\Services\StoreBilling\Commands\ExpireStoreBillingCheckoutCommand;
use App\Services\StoreBilling\Commands\RecordStoreSubscriptionPaymentCommand;
use App\Services\StoreBilling\Commands\SynchronizeStoreSubscriptionCommand;
use Illuminate\Support\Carbon;
use Throwable;

final readonly class ProcessPaymentWebhooksCommand
{
    public function __construct(private MarketplacePaymentRepositoryInterface $payments, private PaymentProviderInterface $provider,
        private SettleVerifiedPaymentCommand $settle, private PaymentConfiguration $configuration, private ExpireVerifiedCheckoutCommand $expire,
        private SynchronizeStoreSubscriptionCommand $subscriptions, private StoreOpeningPaymentRepositoryInterface $openings,
        private StoreSubscriptionRepositoryInterface $subscriptionRecords, private RecordStoreSubscriptionPaymentCommand $subscriptionPayments,
        private ExpireStoreBillingCheckoutCommand $expireBilling, private AdvertisingCheckoutRepositoryInterface $advertising) {}

    public function processPaymentWebhooks(): int
    {
        $events = $this->payments->pendingEvents(MaintenanceLimits::DEFAULT_BATCH_SIZE);
        foreach ($events as $event) {
            try {
                $this->process($event);
            } catch (Throwable) {
                $this->payments->retryEvent($event->id);
            }
        }

        return count($events);
    }

    private function process(object $event): void
    {
        if (str_starts_with($event->type, 'customer.subscription.')) {
            if ($event->account_reference !== null || ! is_string($event->subscription_reference) || $event->subscription_event_at === null) {
                $this->payments->completeEvent($event->id, 'review');

                return;
            }
            $handled = $this->subscriptions->synchronizeStoreSubscription($event->subscription_reference,
                Carbon::parse($event->subscription_event_at)->toDateTimeImmutable());
            $this->payments->completeEvent($event->id, $handled ? 'processed' : 'ignored');

            return;
        }
        if (str_starts_with($event->type, 'dispute.')) {
            if ($event->dispute_reference === null) {
                $this->payments->completeEvent($event->id, 'review');

                return;
            }
            $platform = $this->configuration->getBachsPlatformAccountReference();
            $account = $event->account_reference === $platform ? null : $event->account_reference;
            $dispute = $this->provider->verifyDispute($account, $event->dispute_reference);
            $this->payments->recordVerifiedDispute($event->id, $dispute);

            return;
        }
        if ($event->type === 'collection.succeeded' && $event->checkout_reference === null
            && $event->account_reference === null && $event->charge_reference !== null) {
            $verified = $this->provider->verifyPaymentTransaction(null, $event->charge_reference);
            if ($verified->providerPaymentReference !== $event->charge_reference) {
                $this->payments->completeEvent($event->id, 'review');

                return;
            }
            if ($verified->subscriptionReference !== null) {
                $this->subscriptionPayments->recordStoreSubscriptionPayment($verified);
                $this->payments->completeEvent($event->id, 'processed');

                return;
            }
        }
        if (! in_array($event->type, ['checkout.completed', 'collection.succeeded', 'checkout.expired'], true)
            || $event->checkout_reference === null) {
            $this->payments->completeEvent($event->id, 'ignored');

            return;
        }
        if ($event->account_reference === null && $this->advertising->ownsCheckout($event->checkout_reference)) {
            $this->payments->completeEvent($event->id, 'processed');

            return;
        }
        if ($event->type === 'checkout.expired' && $event->account_reference === null
            && $this->expireBilling->expireStoreBillingCheckout($event->checkout_reference)) {
            $this->payments->completeEvent($event->id, 'processed');

            return;
        }
        $platform = $this->payments->matchPlatformPayment($event->checkout_reference);
        if ($platform !== null) {
            $platformReference = $this->configuration->getBachsPlatformAccountReference();
            if ($platformReference === null || ($event->account_reference !== null && $event->account_reference !== $platformReference)) {
                $this->payments->completeEvent($event->id, 'review');

                return;
            }
            $payment = $platform;
        } else {
            $payment = $event->account_reference === null ? null
                : $this->payments->matchPayment($event->account_reference, $event->checkout_reference);
        }
        if ($event->charge_reference === null && $event->type === 'checkout.completed') {
            $this->payments->completeEvent($event->id, 'ignored');

            return;
        }
        if ($payment === null && $event->account_reference === null && $this->processStoreBilling($event)) {
            $this->payments->completeEvent($event->id, 'processed');

            return;
        }
        if ($payment === null) {
            $this->payments->retryEvent($event->id);

            return;
        }
        $account = $payment->collection_model === PaymentCollectionModel::PlatformEscrow ? null : $payment->account_reference;
        if ($event->type === 'checkout.expired') {
            $session = $this->provider->verifyCheckoutSession($account, $event->checkout_reference);
            $this->expire->expireVerifiedCheckout($event->id, $payment, $session);

            return;
        }
        if ($event->charge_reference === null) {
            $this->payments->retryEvent($event->id);

            return;
        }
        $verified = $this->provider->verifyPaymentTransaction($account, $event->charge_reference);
        if (in_array($verified->providerPaymentStatus, ['created', 'processing'], true)) {
            $this->payments->retryEvent($event->id);

            return;
        }
        if ($verified->providerPaymentReference !== $event->charge_reference) {
            $this->payments->completeEvent($event->id, 'review');

            return;
        }
        $this->settle->settleVerifiedPayment($event->id, $payment, $verified);
    }

    private function processStoreBilling(object $event): bool
    {
        if ($this->openings->ownsCheckout($event->checkout_reference)
            || $this->subscriptionRecords->ownsCheckout($event->checkout_reference)) {
            if ($event->type === 'checkout.expired') {
                return true;
            }
            if ($event->charge_reference === null) {
                return false;
            }
            $verified = $this->provider->verifyPaymentTransaction(null, $event->charge_reference);
            if ($verified->providerPaymentReference !== $event->charge_reference
                || $verified->providerCheckoutReference !== $event->checkout_reference || ! $verified->paymentSucceeded) {
                return false;
            }
            if ($this->subscriptionRecords->ownsCheckout($event->checkout_reference)) {
                if ($verified->subscriptionReference === null) {
                    return false;
                }
                $this->subscriptionPayments->recordStoreSubscriptionPayment($verified);
            }

            return true;
        }

        return false;
    }
}
