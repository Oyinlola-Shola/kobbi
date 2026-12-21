<?php

declare(strict_types=1);

namespace App\Services\Inventory\Queries;

use App\Interfaces\InventoryRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListStoreInventoryQuery
{
    public function __construct(private InventoryRepositoryInterface $inventoryRepository)
    {
    }

    public function listStoreInventory(User $user, string $storeId, int $perPage): CursorPaginator
    {
        return $this->inventoryRepository->listStoreInventory($user, $storeId, $perPage);
    }
}
