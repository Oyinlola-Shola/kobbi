<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\StockReservationStatus;
use App\Models\StockReservation;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface InventoryRepositoryInterface
{
    public function reserveVariantStock(string $storeId, string $variantId, string $reservationKey, int $quantity, string $expiresAt): StockReservation;

    public function resolveStockReservation(User $actor, string $storeId, string $reservationKey, StockReservationStatus $resolution, string $reason): StockReservation;

    public function expireStockReservations(int $limit): int;

    public function adjustStoreInventory(User $user, string $storeId, string $variantId, int $quantityChange, string $reason): InventoryItem;

    public function listStoreInventory(User $user, string $storeId, int $perPage): CursorPaginator;
}
