<?php

declare(strict_types=1);

namespace App\Services\StockMovements\Queries;

use App\Interfaces\InventoryRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetStoreStockMovementsQuery
{
    public function __construct(private InventoryRepositoryInterface $inventory) {}

    public function getStoreStockMovements(string $storeId): LengthAwarePaginator
    {
        return $this->inventory->getStoreStockMovements($storeId);
    }
}
