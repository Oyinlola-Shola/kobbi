<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\StorePermission;
use App\Interfaces\StockMovementRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\StockMovement;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class EloquentStockMovementRepository implements StockMovementRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access) {}

    public function listMovements(User $user, string $storeId, int $perPage, ?string $variantId = null): CursorPaginator
    {
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::InventoryManage);

        $movements = StockMovement::query()->where('store_id', $storeId);
        if ($variantId !== null) {
            $inventory = InventoryItem::query()->where('store_id', $storeId)->where('product_variant_id', $variantId)->firstOrFail();
            $movements->where('inventory_item_id', $inventory->id);
        }

        return $movements->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }
}
