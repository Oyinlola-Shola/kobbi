<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\InsufficientInventoryException;
use App\Interfaces\InventoryRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseInventoryRepository implements InventoryRepositoryInterface
{
    public function getStoreInventory(string $storeId): LengthAwarePaginator
    {
        return DB::table('inventory_items')->join('product_variants', 'product_variants.id', '=', 'inventory_items.product_variant_id')
            ->where('inventory_items.store_id', $storeId)->whereNull('product_variants.archived_at')
            ->select('inventory_items.*')->orderBy('inventory_items.id')->paginate(25);
    }

    public function getStoreStockMovements(string $storeId): LengthAwarePaginator
    {
        return DB::table('stock_movements')
            ->join('inventory_items', 'inventory_items.id', '=', 'stock_movements.inventory_item_id')
            ->where('stock_movements.store_id', $storeId)
            ->where('inventory_items.store_id', $storeId)
            ->select('stock_movements.*', 'inventory_items.product_variant_id')
            ->orderByDesc('stock_movements.created_at')->orderByDesc('stock_movements.id')->paginate(25);
    }

    public function adjustStoreInventory(string $storeId, string $variantId, int $delta, string $reason, User $user): array
    {
        return DB::transaction(function () use ($storeId, $variantId, $delta, $reason, $user): array {
            $item = DB::table('inventory_items')->join('product_variants', 'product_variants.id', '=', 'inventory_items.product_variant_id')
                ->where('inventory_items.store_id', $storeId)->whereNull('product_variants.archived_at')
                ->where('inventory_items.product_variant_id', $variantId)->select('inventory_items.*')->lockForUpdate()->firstOrFail();
            $quantity = $item->quantity_on_hand + $delta;
            if ($quantity < $item->quantity_reserved) {
                throw new InsufficientInventoryException;
            }
            DB::table('inventory_items')->where('id', $item->id)->where('store_id', $storeId)
                ->update(['quantity_on_hand' => $quantity, 'updated_at' => now()]);
            $movementId = (string) Str::uuid();
            DB::table('stock_movements')->insert([
                'id' => $movementId, 'store_id' => $storeId, 'inventory_item_id' => $item->id,
                'user_id' => $user->id, 'quantity_delta' => $delta, 'reason' => $reason, 'created_at' => now(),
            ]);

            return ['variantId' => $variantId, 'quantityOnHand' => $quantity,
                'quantityReserved' => (int) $item->quantity_reserved, 'movementId' => $movementId];
        });
    }
}
