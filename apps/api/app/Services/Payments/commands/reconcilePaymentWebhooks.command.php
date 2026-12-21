<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Enums\PaymentWebhookEventType;
use App\Errors\VerifiedPaymentMismatchException;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\PaymentReconciliationRepositoryInterface;
use App\Services\Escrow\Commands\HoldOrderProceedsInEscrowCommand;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class ReconcilePaymentWebhooksCommand
{
    public function __construct(
        private PaymentReconciliationRepositoryInterface $events,
        private PaymentProviderInterface $provider,
        private HoldOrderProceedsInEscrowCommand $escrow,
    ) {
    }

    public function reconcilePaymentWebhooks(): int
    {
        $processed = 0;
        foreach ($this->events->getPendingPaymentEvents() as $stored) {
            try {
                $this->reconcileEvent($stored);
                $processed++;
            } catch (Throwable $exception) {
                $this->events->deferPaymentEvent($stored['id']);
                Log::warning('Payment webhook reconciliation deferred.', ['inboxId' => $stored['id'], 'exceptionType' => $exception::class]);
            }
        }

        return $processed;
    }

    private function reconcileEvent(array $stored): void
    {
        $event = $this->provider->parseWebhookEvent($stored['body']);
        $account = $event->providerConnectedAccountReference;
        $checkout = $event->eventData['checkout_id'] ?? null;
        $reference = $event->eventData['reference'] ?? null;
        $charge = $event->eventData['charge_id'] ?? null;
        if ($event->eventType !== PaymentWebhookEventType::CollectionSucceeded->value || ! is_string($account) || ! is_string($checkout)
            || ! is_string($reference) || ! is_string($charge) || $account === '' || $checkout === '' || $reference === '' || $charge === '') {
            throw new VerifiedPaymentMismatchException;
        }
        $payment = $this->events->findPaymentForEvent($account, $checkout, $reference);
        if ($payment === null) {
            throw new VerifiedPaymentMismatchException;
        }
        $verified = $this->provider->verifyPaymentTransaction($account, $charge);
        if ($verified->providerPaymentReference !== $charge) {
            throw new VerifiedPaymentMismatchException;
        }
        $this->escrow->holdOrderProceedsInEscrow($payment->store_id, $payment->id, $verified);
        $this->events->markPaymentEventProcessed($stored['id']);
    }
}
