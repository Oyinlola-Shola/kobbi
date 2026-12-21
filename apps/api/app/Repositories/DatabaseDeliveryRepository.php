<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Errors\DeliveryUnavailableException;
use App\Interfaces\DeliveryRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseDeliveryRepository implements DeliveryRepositoryInterface
{
    public function createDelivery(string $storeId, string $orderId, string $carrier, string $trackingNumber): array
    {
        return DB::transaction(function () use ($storeId, $orderId, $carrier, $trackingNumber): array {
            $order = DB::table('orders')->where('store_id', $storeId)->where('id', $orderId)->lockForUpdate()->firstOrFail();
            if ($order->status !== OrderStatus::Paid->value || DB::table('deliveries')->where('order_id', $orderId)->exists()) {
                throw new DeliveryUnavailableException;
            }
            $delivery = ['id' => (string) Str::uuid(), 'order_id' => $orderId, 'store_id' => $storeId,
                'carrier' => $carrier, 'tracking_number' => $trackingNumber, 'shipped_at' => now()];
            DB::table('deliveries')->insert($delivery);

            return $delivery;
        });
    }

    public function markDeliveryDelivered(string $storeId, string $deliveryId): array
    {
        return DB::transaction(function () use ($storeId, $deliveryId): array {
            $delivery = DB::table('deliveries')->where('store_id', $storeId)->where('id', $deliveryId)->lockForUpdate()->firstOrFail();
            if ($delivery->delivered_at === null) {
                $delivery->delivered_at = now();
                DB::table('deliveries')->where('id', $deliveryId)->where('store_id', $storeId)->update(['delivered_at' => $delivery->delivered_at]);
            }

            return (array) $delivery;
        });
    }

    public function getStoreDeliveries(string $storeId): array
    {
        return DB::table('deliveries')->where('store_id', $storeId)->orderByDesc('shipped_at')->limit(100)->get()->all();
    }

    public function getBuyerTracking(string $userId, string $orderId): array
    {
        DB::table('orders')->where('buyer_user_id', $userId)->where('id', $orderId)->firstOrFail();

        return ['delivery' => DB::table('deliveries')->where('order_id', $orderId)->first()];
    }
}
