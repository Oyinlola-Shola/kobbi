<?php

declare(strict_types=1);

namespace App\Interfaces;

interface OrderDisputeRepositoryInterface
{
    public function openOrderDispute(string $userId, string $orderId, string $reason): array;

    public function getOrderDisputes(string $userId, string $orderId): array;

    public function addOrderDisputeEvidence(string $userId, string $orderId, string $disputeId, string $body): array;
}
