<?php

declare(strict_types=1);

namespace App\Services\Inventory\Commands;

use App\Constants\MaintenanceLimits;
use App\Interfaces\InventoryRepositoryInterface;

final readonly class ExpireStockReservationsCommand
{
    public function __construct(private InventoryRepositoryInterface $inventoryRepository)
    {
    }

    public function expireStockReservations(int $limit = MaintenanceLimits::DEFAULT_BATCH_SIZE): int
    {
        return $this->inventoryRepository->expireStockReservations(
            min(MaintenanceLimits::MAXIMUM_BATCH_SIZE, max(MaintenanceLimits::MINIMUM_BATCH_SIZE, $limit)),
        );
    }
}
