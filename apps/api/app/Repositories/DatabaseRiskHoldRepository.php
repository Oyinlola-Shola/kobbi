<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\RiskHoldRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseRiskHoldRepository implements RiskHoldRepositoryInterface
{
    public function hasActiveRiskHold(string $storeId, ?string $orderId): bool
    {
        return DB::table('risk_holds')->where('store_id', $storeId)->whereNull('cleared_at')
            ->where(function ($query) use ($orderId): void {
                $query->whereNull('order_id');
                if ($orderId !== null) {
                    $query->orWhere('order_id', $orderId);
                }
            })->exists();
    }

    public function hasAnyActiveStoreRiskHold(string $storeId): bool
    {
        return DB::table('risk_holds')->where('store_id', $storeId)->whereNull('cleared_at')->exists();
    }

    public function placeRiskHold(string $storeId, ?string $orderId, string $actorId, string $reason): array
    {
        return DB::transaction(function () use ($storeId, $orderId, $actorId, $reason): array {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            if ($orderId !== null) {
                DB::table('orders')->where('store_id', $storeId)->where('id', $orderId)->firstOrFail();
            }
            $id = (string) Str::uuid();
            DB::table('risk_holds')->insert(['id' => $id, 'store_id' => $storeId, 'order_id' => $orderId,
                'placed_by' => $actorId, 'reason' => $reason, 'created_at' => now()]);

            return ['id' => $id];
        });
    }

    public function clearRiskHold(string $storeId, string $holdId, string $actorId, string $reason): array
    {
        return DB::transaction(function () use ($storeId, $holdId, $actorId, $reason): array {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $hold = DB::table('risk_holds')->where('store_id', $storeId)->where('id', $holdId)->lockForUpdate()->firstOrFail();
            if ($hold->cleared_at === null) {
                DB::table('risk_holds')->where('id', $holdId)->update([
                    'cleared_by' => $actorId, 'clearance_reason' => $reason, 'cleared_at' => now(),
                ]);
            }

            return ['id' => $holdId];
        });
    }
}
