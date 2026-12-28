<?php

declare(strict_types=1);

namespace App\Services\OrderReceipts\Commands;

use App\Enums\OrderStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Models\MarketplaceOrder;
use App\Models\User;
use App\Services\Escrow\Commands\ReleaseEligibleOrderEscrowCommand;

final readonly class ConfirmOrderReceiptCommand
{
    public function __construct(private OrderRepositoryInterface $orders, private OrderFulfilmentRepositoryInterface $fulfilment,
        private ReleaseEligibleOrderEscrowCommand $release) {}

    public function confirmOrderReceipt(User $buyer, string $orderId): MarketplaceOrder
    {
        $result = $this->orders->transaction(function () use ($buyer, $orderId): MarketplaceOrder {
            $order = $this->orders->buyerOrder($buyer, $orderId, true);
            if ($order->status === OrderStatus::ReceiptConfirmed) {
                return $order;
            }
            if ($order->status !== OrderStatus::Delivered || $this->fulfilment->hasOpenDispute($orderId)) {
                throw new RequestConflictException();
            }
            $this->fulfilment->confirmReceipt($orderId, $buyer->id);
            $this->orders->transition($order, OrderStatus::ReceiptConfirmed, $buyer->id);

            return $order;
        });
        $this->release->releaseEligibleOrderEscrow($orderId);

        return $result;
    }
}
