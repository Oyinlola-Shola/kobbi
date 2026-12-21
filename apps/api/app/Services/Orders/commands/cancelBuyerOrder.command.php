<?php

declare(strict_types=1);

namespace App\Services\Orders\Commands;

use App\Interfaces\OrderRepositoryInterface;

final readonly class CancelBuyerOrderCommand
{
    public function __construct(private OrderRepositoryInterface $orders) {}

    public function cancelBuyerOrder(string $userId, string $orderId): array
    {
        return $this->orders->cancelBuyerOrder($userId, $orderId);
    }
}
