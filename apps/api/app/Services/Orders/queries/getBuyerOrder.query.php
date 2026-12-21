<?php

declare(strict_types=1);

namespace App\Services\Orders\Queries;

use App\Interfaces\OrderRepositoryInterface;

final readonly class GetBuyerOrderQuery
{
    public function __construct(private OrderRepositoryInterface $orders) {}

    public function getBuyerOrder(string $userId, string $orderId): array
    {
        return $this->orders->getBuyerOrder($userId, $orderId);
    }
}
