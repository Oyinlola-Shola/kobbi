<?php

declare(strict_types=1);

namespace App\Services\Inventory\Commands;

use App\Interfaces\InventoryRepositoryInterface;
use App\Models\InventoryItem;
use App\Models\User;

final readonly class AdjustStoreInventoryCommand
{
    public function __construct(private InventoryRepositoryInterface $inventoryRepository)
    {
    }

    public function adjustStoreInventory(User $user, string $storeId, string $variantId, int $quantityChange, string $reason): InventoryItem
    {
        return $this->inventoryRepository->adjustStoreInventory($user, $storeId, $variantId, $quantityChange, $reason);
    }
}
