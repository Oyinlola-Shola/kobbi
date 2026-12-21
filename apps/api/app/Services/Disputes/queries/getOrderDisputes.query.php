<?php

declare(strict_types=1);

namespace App\Services\Disputes\Queries;

use App\Interfaces\OrderDisputeRepositoryInterface;

final readonly class GetOrderDisputesQuery
{
    public function __construct(private OrderDisputeRepositoryInterface $disputes) {}

    public function getOrderDisputes(string $userId, string $orderId): array
    {
        return $this->disputes->getOrderDisputes($userId, $orderId);
    }
}
