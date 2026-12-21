<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface InventoryRepositoryInterface
{
    public function getStoreInventory(string $storeId): LengthAwarePaginator;

    public function getStoreStockMovements(string $storeId): LengthAwarePaginator;

    public function adjustStoreInventory(string $storeId, string $variantId, int $delta, string $reason, User $user): array;
}
