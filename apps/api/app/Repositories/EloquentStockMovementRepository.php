<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\StorePermission;
use App\Interfaces\StockMovementRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class EloquentStockMovementRepository implements StockMovementRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access) {}

    public function listMovements(User $user, string $storeId, int $perPage): CursorPaginator
    {
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::InventoryManage);

        return StockMovement::query()->where('store_id', $storeId)->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }
}
