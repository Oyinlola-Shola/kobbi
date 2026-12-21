<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Errors\OrderCannotBeCancelledException;
use App\Interfaces\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class DatabaseOrderRepository implements OrderRepositoryInterface
{
    public function getStoreOrders(string $storeId): LengthAwarePaginator
    {
        return DB::table('orders')->where('store_id', $storeId)
            ->select('id', 'store_id', 'status', 'total_minor', 'currency', 'created_at')
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(25);
    }

    public function getStoreOrder(string $storeId, string $orderId): array
    {
        $order = DB::table('orders')->where('store_id', $storeId)->where('id', $orderId)->firstOrFail();

        return $this->orderDetails($order);
    }

    public function getBuyerOrders(string $userId): LengthAwarePaginator
    {
        return DB::table('orders')->where('buyer_user_id', $userId)
            ->select('id', 'store_id', 'status', 'total_minor', 'currency', 'created_at')
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(25);
    }

    public function getBuyerOrder(string $userId, string $orderId): array
    {
        $order = DB::table('orders')->where('buyer_user_id', $userId)->where('id', $orderId)->firstOrFail();

        return $this->orderDetails($order);
    }

    private function orderDetails(object $order): array
    {
        $items = DB::table('order_items')->where('order_id', $order->id)->where('store_id', $order->store_id)
            ->get(['product_variant_id', 'product_name', 'variant_name', 'quantity', 'unit_price_minor', 'currency']);

        return ['id' => $order->id, 'storeId' => $order->store_id, 'status' => $order->status,
            'total' => ['amountMinor' => (int) $order->total_minor, 'currency' => $order->currency],
            'items' => $items->map(static fn ($item): array => [
                'variantId' => $item->product_variant_id, 'name' => $item->product_name, 'variantName' => $item->variant_name,
                'quantity' => (int) $item->quantity, 'unitPrice' => ['amountMinor' => (int) $item->unit_price_minor, 'currency' => $item->currency],
            ])->all()];
    }

    public function cancelBuyerOrder(string $userId, string $orderId): array
    {
        return DB::transaction(function () use ($userId, $orderId): array {
            $order = DB::table('orders')->where('buyer_user_id', $userId)->where('id', $orderId)->lockForUpdate()->firstOrFail();
            if ($order->status === OrderStatus::Cancelled->value) {
                return $this->getBuyerOrder($userId, $orderId);
            }
            if ($order->status !== OrderStatus::PendingPayment->value
                || DB::table('payment_transactions')->where('order_id', $orderId)->exists()) {
                throw new OrderCannotBeCancelledException;
            }
            $this->cancelPendingOrder($order);

            return $this->getBuyerOrder($userId, $orderId);
        });
    }

    public function expireUnpaidOrders(int $maximumAgeMinutes): int
    {
        $cutoff = now()->subMinutes($maximumAgeMinutes);
        $ids = DB::table('orders')->where('status', OrderStatus::PendingPayment->value)->where('created_at', '<=', $cutoff)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('payment_transactions')
                ->whereColumn('payment_transactions.order_id', 'orders.id'))->orderBy('created_at')->limit(100)->pluck('id');
        $expired = 0;
        foreach ($ids as $id) {
            $expired += (int) DB::transaction(function () use ($id, $cutoff): bool {
                $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
                if ($order === null || $order->status !== OrderStatus::PendingPayment->value
                    || $order->created_at > $cutoff->toDateTimeString()
                    || DB::table('payment_transactions')->where('order_id', $id)->exists()) {
                    return false;
                }
                $this->cancelPendingOrder($order);

                return true;
            });
        }

        return $expired;
    }

    private function cancelPendingOrder(object $order): void
    {
        $reservations = DB::table('stock_reservations')->where('order_id', $order->id)
            ->where('store_id', $order->store_id)->whereNull('released_at')->orderBy('product_variant_id')->lockForUpdate()->get();
        foreach ($reservations as $reservation) {
            DB::table('inventory_items')->where('store_id', $order->store_id)
                ->where('product_variant_id', $reservation->product_variant_id)->lockForUpdate()->firstOrFail();
            DB::table('inventory_items')->where('store_id', $order->store_id)
                ->where('product_variant_id', $reservation->product_variant_id)
                ->decrement('quantity_reserved', (int) $reservation->quantity, ['updated_at' => now()]);
            DB::table('stock_reservations')->where('id', $reservation->id)->update(['released_at' => now()]);
        }
        DB::table('orders')->where('id', $order->id)->update(['status' => OrderStatus::Cancelled->value, 'updated_at' => now()]);
    }
}
