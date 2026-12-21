<?php

declare(strict_types=1);

namespace App\Services\Disputes\Commands;

use App\Interfaces\OrderDisputeRepositoryInterface;

final readonly class OpenOrderDisputeCommand
{
    public function __construct(private OrderDisputeRepositoryInterface $disputes) {}

    public function openOrderDispute(string $userId, string $orderId, string $reason): array
    {
        return $this->disputes->openOrderDispute($userId, $orderId, $reason);
    }
}
