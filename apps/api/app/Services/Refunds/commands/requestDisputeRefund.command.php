<?php

declare(strict_types=1);

namespace App\Services\Refunds\Commands;

use App\Configs\RefundConfiguration;
use App\Errors\OrderDisputeUnavailableException;
use App\Interfaces\OrderRefundRepositoryInterface;

final readonly class RequestDisputeRefundCommand
{
    public function __construct(private OrderRefundRepositoryInterface $refunds, private RefundConfiguration $configuration) {}

    public function requestDisputeRefund(string $disputeId, string $actorId, string $reason): array
    {
        if (! $this->configuration->isExecutionEnabled()) {
            throw new OrderDisputeUnavailableException;
        }

        return $this->refunds->requestDisputeRefund($disputeId, $actorId, $reason);
    }
}
