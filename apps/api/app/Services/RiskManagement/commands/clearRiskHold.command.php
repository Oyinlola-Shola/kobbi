<?php

declare(strict_types=1);

namespace App\Services\RiskManagement\Commands;

use App\Interfaces\RiskHoldRepositoryInterface;

final readonly class ClearRiskHoldCommand
{
    public function __construct(private RiskHoldRepositoryInterface $risk) {}

    public function clearRiskHold(string $storeId, string $holdId, string $actorId, string $reason): array
    {
        return $this->risk->clearRiskHold($storeId, $holdId, $actorId, $reason);
    }
}
