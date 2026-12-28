<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Dtos\Payments\VerifiedCheckoutSession;
use App\Enums\OrderStatus;
use App\Enums\CheckoutSessionOutcome;
use App\Enums\PaymentStatus;
use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\PaymentSettlementRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Models\MarketplacePayment;
use App\Services\Inventory\Commands\ReleaseStockReservationCommand;
use App\Types\Money;

final readonly class ExpireVerifiedCheckoutCommand
{
    public function __construct(private PaymentSettlementRepositoryInterface $settlement,
        private MarketplacePaymentRepositoryInterface $events, private OrderRepositoryInterface $orders,
        private UserRepositoryInterface $users, private ReleaseStockReservationCommand $release) {}

    public function expireVerifiedCheckout(string $eventId, MarketplacePayment $payment, VerifiedCheckoutSession $session): void
    {
        $this->settlement->transaction(function () use ($eventId, $payment, $session): void {
            $order = $this->settlement->lockOrder($payment->order_id);
            $current = $this->settlement->lockPayment($payment->id);
            $event = $this->settlement->lockEvent($eventId);
            if ($event === null || $event->status !== 'pending') {
                return;
            }
            if ($current->status === PaymentStatus::Failed || $order->status !== OrderStatus::AwaitingPayment) {
                $this->events->completeEvent($eventId, 'processed');

                return;
            }
            if ($session->id !== $current->checkout_reference || $session->reference !== $current->reference
                || ! $session->amount->equals(Money::fromMinorUnits($order->total_minor, $order->currency))) {
                $this->events->completeEvent($eventId, 'review');

                return;
            }
            if ($session->outcome === CheckoutSessionOutcome::Uncertain) {
                $this->events->completeEvent($eventId, 'processed');

                return;
            }
            $buyer = $this->users->findUserById($order->buyer_user_id);
            if ($buyer === null) {
                $this->events->completeEvent($eventId, 'review');

                return;
            }
            foreach ($order->items as $item) {
                $this->release->releaseStockReservation($buyer, $order->store_id, 'order:'.$order->id.':'.$item->variant_id);
            }
            $this->settlement->markFailed($current);
            $this->orders->transition($order, $session->outcome === CheckoutSessionOutcome::ExpiredUnpaid ? OrderStatus::Expired : OrderStatus::Cancelled, null);
            $this->events->completeEvent($eventId, 'processed');
        });
    }
}
