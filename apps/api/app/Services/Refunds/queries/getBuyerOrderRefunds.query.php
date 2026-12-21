<?php

declare(strict_types=1);

namespace App\Services\Refunds\Queries;

use App\Interfaces\OrderRefundRepositoryInterface;

final readonly class GetBuyerOrderRefundsQuery
{
    public function __construct(private OrderRefundRepositoryInterface $refunds) {}

    public function getBuyerOrderRefunds(string $userId, string $orderId): array
    {
        return $this->refunds->getBuyerOrderRefunds($userId, $orderId);
    }
}
