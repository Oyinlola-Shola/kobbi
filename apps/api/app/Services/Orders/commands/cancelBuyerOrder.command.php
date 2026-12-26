<?php

declare(strict_types=1);

namespace App\Services\Orders\Commands;

use App\Enums\OrderStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Models\MarketplaceOrder;
use App\Models\User;
use App\Services\Inventory\Commands\ReleaseStockReservationCommand;

final readonly class CancelBuyerOrderCommand
{
    public function __construct(private OrderRepositoryInterface $orders, private ReleaseStockReservationCommand $release, private MarketplacePaymentRepositoryInterface $payments) {}

    public function cancelBuyerOrder(User $buyer, string $orderId): MarketplaceOrder
    {
        return $this->orders->transaction(function () use ($buyer, $orderId): MarketplaceOrder {
            $order = $this->orders->buyerOrder($buyer, $orderId, true);
            if ($order->status === OrderStatus::Cancelled) {
                return $order;
            }
            if ($order->status !== OrderStatus::AwaitingPayment || $order->expires_at->isPast() || $this->payments->existsForOrder($orderId)) {
                throw new RequestConflictException();
            }
            foreach ($order->items as $item) {
                $this->release->releaseStockReservation($buyer, $order->store_id, 'order:'.$order->id.':'.$item->variant_id);
            }
            $this->orders->transition($order, OrderStatus::Cancelled, $buyer->id);

            return $order;
        });
    }
}
