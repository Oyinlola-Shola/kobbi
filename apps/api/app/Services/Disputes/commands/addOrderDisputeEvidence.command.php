<?php

declare(strict_types=1);

namespace App\Services\Disputes\Commands;

use App\Interfaces\OrderDisputeRepositoryInterface;

final readonly class AddOrderDisputeEvidenceCommand
{
    public function __construct(private OrderDisputeRepositoryInterface $disputes) {}

    public function addOrderDisputeEvidence(string $userId, string $orderId, string $disputeId, string $body): array
    {
        return $this->disputes->addOrderDisputeEvidence($userId, $orderId, $disputeId, $body);
    }
}
