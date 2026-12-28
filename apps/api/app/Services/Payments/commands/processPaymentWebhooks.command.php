<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Constants\MaintenanceLimits;
use App\Enums\PaymentCollectionModel;
use App\Configs\PaymentConfiguration;
use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use Throwable;

final readonly class ProcessPaymentWebhooksCommand
{
    public function __construct(private MarketplacePaymentRepositoryInterface $payments, private PaymentProviderInterface $provider,
        private SettleVerifiedPaymentCommand $settle, private PaymentConfiguration $configuration) {}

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
        if (str_starts_with($event->type, 'dispute.')) {
            $this->payments->completeEvent($event->id, 'review');

            return;
        }
        if (! in_array($event->type, ['checkout.completed', 'collection.succeeded'], true)
            || $event->checkout_reference === null) {
            $this->payments->completeEvent($event->id, 'ignored');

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
        if ($payment === null || $event->charge_reference === null) {
            $this->payments->retryEvent($event->id);

            return;
        }
        $verified = $this->provider->verifyPaymentTransaction(
            $payment->collection_model === PaymentCollectionModel::PlatformEscrow ? null : $payment->account_reference, $event->charge_reference,
        );
        if ($verified->providerPaymentReference !== $event->charge_reference) {
            $this->payments->completeEvent($event->id, 'review');

            return;
        }
        $this->settle->settleVerifiedPayment($event->id, $payment, $verified);
    }
}
