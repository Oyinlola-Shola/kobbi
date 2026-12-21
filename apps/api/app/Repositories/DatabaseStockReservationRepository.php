<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\InsufficientInventoryException;
use App\Interfaces\StockReservationRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseStockReservationRepository implements StockReservationRepositoryInterface
{
    public function consumeOrderStockReservations(string $storeId, string $orderId, string $buyerId): void
    {
        DB::transaction(function () use ($storeId, $orderId, $buyerId): void {
            $reservations = DB::table('stock_reservations')->where('store_id', $storeId)->where('order_id', $orderId)
                ->orderBy('product_variant_id')->lockForUpdate()->get();
            if ($reservations->isEmpty()) {
                throw new InsufficientInventoryException;
            }
            foreach ($reservations as $reservation) {
                if ($reservation->consumed_at !== null) {
                    continue;
                }
                $item = DB::table('inventory_items')->where('store_id', $storeId)
                    ->where('product_variant_id', $reservation->product_variant_id)->lockForUpdate()->firstOrFail();
                $quantity = (int) $reservation->quantity;
                if ($reservation->released_at !== null || $quantity <= 0 || $item->quantity_reserved < $quantity
                    || $item->quantity_on_hand < $quantity) {
                    throw new InsufficientInventoryException;
                }
                DB::table('inventory_items')->where('id', $item->id)->where('store_id', $storeId)->update([
                    'quantity_reserved' => $item->quantity_reserved - $quantity,
                    'quantity_on_hand' => $item->quantity_on_hand - $quantity, 'updated_at' => now(),
                ]);
                DB::table('stock_movements')->insert(['id' => (string) Str::uuid(), 'store_id' => $storeId,
                    'inventory_item_id' => $item->id, 'user_id' => $buyerId, 'quantity_delta' => -$quantity,
                    'reason' => 'Order payment '.$orderId, 'created_at' => now()]);
                DB::table('stock_reservations')->where('id', $reservation->id)->update(['consumed_at' => now()]);
            }
        });
    }
}
