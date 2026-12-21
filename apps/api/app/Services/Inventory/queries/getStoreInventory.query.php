<?php

declare(strict_types=1);

namespace App\Services\Inventory\Queries;

use App\Interfaces\InventoryRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetStoreInventoryQuery
{
    public function __construct(private InventoryRepositoryInterface $inventory) {}

    public function getStoreInventory(string $storeId): LengthAwarePaginator
    {
        return $this->inventory->getStoreInventory($storeId);
    }
}
