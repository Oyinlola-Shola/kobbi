<?php

declare(strict_types=1);

namespace App\Services\Escrow\Commands;

use App\Constants\MaintenanceLimits;
use App\Interfaces\OrderFulfilmentRepositoryInterface;

final readonly class ReleasePendingEscrowsCommand
{
    public function __construct(private OrderFulfilmentRepositoryInterface $fulfilment, private ReleaseEligibleOrderEscrowCommand $release) {}

    public function releasePendingEscrows(): int
    {
        $count = 0;
        foreach ($this->fulfilment->releasableOrders(MaintenanceLimits::DEFAULT_BATCH_SIZE) as $orderId) {
            $count += (int) $this->release->releaseEligibleOrderEscrow($orderId);
        }

        return $count;
    }
}
