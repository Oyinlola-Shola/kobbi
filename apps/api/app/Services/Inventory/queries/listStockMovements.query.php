<?php

declare(strict_types=1);

namespace App\Services\Inventory\Queries;

use App\Interfaces\StockMovementRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListStockMovementsQuery
{
    public function __construct(private StockMovementRepositoryInterface $repository) {}

    public function listStockMovements(User $user, string $storeId, int $perPage, ?string $variantId = null): CursorPaginator
    {
        return $this->repository->listMovements($user, $storeId, $perPage, $variantId);
    }
}
