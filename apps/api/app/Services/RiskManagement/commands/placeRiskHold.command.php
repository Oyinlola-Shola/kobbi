<?php

declare(strict_types=1);

namespace App\Services\RiskManagement\Commands;

use App\Interfaces\RiskHoldRepositoryInterface;

final readonly class PlaceRiskHoldCommand
{
    public function __construct(private RiskHoldRepositoryInterface $risk) {}

    public function placeRiskHold(string $storeId, ?string $orderId, string $actorId, string $reason): array
    {
        return $this->risk->placeRiskHold($storeId, $orderId, $actorId, $reason);
    }
}
