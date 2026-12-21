<?php

declare(strict_types=1);

namespace App\Services\Inventory\Commands;

use App\Interfaces\InventoryRepositoryInterface;
use App\Models\User;

final readonly class AdjustStoreInventoryCommand
{
    public function __construct(private InventoryRepositoryInterface $inventory) {}

    public function adjustStoreInventory(string $storeId, string $variantId, int $delta, string $reason, User $user): array
    {
        return $this->inventory->adjustStoreInventory($storeId, $variantId, $delta, $reason, $user);
    }
}
