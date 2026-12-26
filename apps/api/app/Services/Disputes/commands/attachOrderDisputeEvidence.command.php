<?php

declare(strict_types=1);

namespace App\Services\Disputes\Commands;

use App\Interfaces\OrderDisputeRepositoryInterface;
use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Models\User;

final readonly class AttachOrderDisputeEvidenceCommand
{
    public function __construct(private OrderDisputeRepositoryInterface $disputes, private OrderFulfilmentRepositoryInterface $fulfilment) {}

    public function attachOrderDisputeEvidence(User $buyer, string $orderId, string $disputeId, string $mediaId): array
    {
        return $this->fulfilment->transaction(fn () => $this->disputes->attachEvidence($buyer, $orderId, $disputeId, $mediaId));
    }
}
