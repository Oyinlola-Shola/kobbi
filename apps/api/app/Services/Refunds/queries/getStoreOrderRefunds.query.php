<?php

declare(strict_types=1);

namespace App\Services\Refunds\Queries;

use App\Interfaces\OrderRefundRepositoryInterface;

final readonly class GetStoreOrderRefundsQuery
{
    public function __construct(private OrderRefundRepositoryInterface $refunds) {}

    public function getStoreOrderRefunds(string $storeId, string $orderId): array
    {
        return $this->refunds->getStoreOrderRefunds($storeId, $orderId);
    }
}
