<?php

declare(strict_types=1);

namespace App\Services\Inventory\Commands;

use App\Enums\StockReservationStatus;
use App\Interfaces\InventoryRepositoryInterface;
use App\Models\StockReservation;
use App\Models\User;

final readonly class CommitReservedStockForPaidOrderCommand
{
    public function __construct(private InventoryRepositoryInterface $inventoryRepository)
    {
    }

    public function commitReservedStockForPaidOrder(User $actor, string $storeId, string $idempotencyKey): StockReservation
    {
        return $this->inventoryRepository->resolveStockReservation(
            $actor, $storeId, $idempotencyKey, StockReservationStatus::Consumed, 'Paid order stock consumption',
        );
    }
}
