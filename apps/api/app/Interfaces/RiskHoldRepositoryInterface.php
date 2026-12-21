<?php

declare(strict_types=1);

namespace App\Interfaces;

interface RiskHoldRepositoryInterface
{
    public function hasActiveRiskHold(string $storeId, ?string $orderId): bool;

    public function hasAnyActiveStoreRiskHold(string $storeId): bool;

    public function placeRiskHold(string $storeId, ?string $orderId, string $actorId, string $reason): array;

    public function clearRiskHold(string $storeId, string $holdId, string $actorId, string $reason): array;
}
