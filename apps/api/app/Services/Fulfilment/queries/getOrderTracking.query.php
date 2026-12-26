<?php

declare(strict_types=1);

namespace App\Services\Fulfilment\Queries;

use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Models\User;

final readonly class GetOrderTrackingQuery
{
    public function __construct(private OrderFulfilmentRepositoryInterface $fulfilment, private OrderRepositoryInterface $orders) {}

    public function getOrderTracking(User $buyer, string $orderId): ?object
    {
        $this->orders->buyerOrder($buyer, $orderId);

        return $this->fulfilment->delivery($orderId);
    }
}
