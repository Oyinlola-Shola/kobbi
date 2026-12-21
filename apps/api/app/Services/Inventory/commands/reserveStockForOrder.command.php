<?php

declare(strict_types=1);

namespace App\Services\Inventory\Commands;

use App\Interfaces\InventoryRepositoryInterface;
use App\Models\StockReservation;

final readonly class ReserveStockForOrderCommand
{
    public function __construct(private InventoryRepositoryInterface $inventoryRepository)
    {
    }

    public function reserveStockForOrder(string $storeId, string $variantId, string $idempotencyKey, int $quantity, string $expiresAt): StockReservation
    {
        return $this->inventoryRepository->reserveVariantStock($storeId, $variantId, $idempotencyKey, $quantity, $expiresAt);
    }
}
