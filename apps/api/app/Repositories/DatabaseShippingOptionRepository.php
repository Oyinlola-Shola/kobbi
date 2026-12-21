<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\ShippingOptionRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseShippingOptionRepository implements ShippingOptionRepositoryInterface
{
    public function getStoreShippingOptions(string $storeId): array
    {
        return DB::table('shipping_options')->where('store_id', $storeId)->orderBy('name')->get()
            ->map(static fn ($option): array => ['id' => $option->id, 'name' => $option->name,
                'price' => ['amountMinor' => (int) $option->price_minor, 'currency' => $option->currency],
                'isActive' => (bool) $option->is_active])->all();
    }

    public function replaceStoreShippingOptions(string $storeId, array $options): array
    {
        return DB::transaction(function () use ($storeId, $options): array {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            DB::table('shipping_options')->where('store_id', $storeId)->update(['is_active' => false, 'updated_at' => now()]);
            foreach ($options as $option) {
                $id = $option['id'] ?? (string) Str::uuid();
                if (isset($option['id'])) {
                    DB::table('shipping_options')->where('store_id', $storeId)->where('id', $id)->firstOrFail();
                }
                DB::table('shipping_options')->upsert([[
                    'id' => $id, 'store_id' => $storeId, 'name' => $option['name'],
                    'price_minor' => $option['price']['amountMinor'], 'currency' => $option['price']['currency'],
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]], ['id'], ['name', 'price_minor', 'currency', 'is_active', 'updated_at']);
            }

            return $this->getStoreShippingOptions($storeId);
        });
    }
}
