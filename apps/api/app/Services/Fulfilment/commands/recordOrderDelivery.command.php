<?php

declare(strict_types=1);

namespace App\Services\Fulfilment\Commands;

use App\Enums\DeliveryAction;
use App\Enums\OrderStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Models\MarketplaceOrder;
use App\Models\User;

final readonly class RecordOrderDeliveryCommand
{
    public function __construct(private OrderFulfilmentRepositoryInterface $fulfilment, private OrderRepositoryInterface $orders) {}

    public function recordOrderDelivery(User $actor, string $storeId, string $orderId, DeliveryAction $action, ?string $tracking): MarketplaceOrder
    {
        return $this->fulfilment->transaction(function () use ($actor, $storeId, $orderId, $action, $tracking): MarketplaceOrder {
            $order = $this->fulfilment->storeOrderForUpdate($actor, $storeId, $orderId);
            $expected = $action === DeliveryAction::Dispatch ? OrderStatus::Paid : OrderStatus::Dispatched;
            if ($order->status !== $expected) {
                throw new RequestConflictException();
            }
            $delivered = $action === DeliveryAction::Deliver;
            $this->fulfilment->saveDelivery($orderId, $storeId, $tracking, $delivered);
            $this->orders->transition($order, $delivered ? OrderStatus::Delivered : OrderStatus::Dispatched, $actor->id);

            return $order->load('items');
        });
    }
}
