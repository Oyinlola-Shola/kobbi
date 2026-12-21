<?php

declare(strict_types=1);

namespace App\Services\Orders\Queries;

use App\Interfaces\OrderRepositoryInterface;

final readonly class GetStoreOrderQuery
{
    public function __construct(private OrderRepositoryInterface $orders) {}

    public function getStoreOrder(string $storeId, string $orderId): array
    {
        return $this->orders->getStoreOrder($storeId, $orderId);
    }
}
