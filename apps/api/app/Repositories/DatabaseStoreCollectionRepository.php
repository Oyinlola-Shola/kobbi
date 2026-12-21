<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\CollectionStatus;
use App\Enums\StorePublicationStatus;
use App\Errors\CollectionArchivedException;
use App\Errors\CollectionProductUnavailableException;
use App\Interfaces\StoreCollectionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseStoreCollectionRepository implements StoreCollectionRepositoryInterface
{
    public function getMarketplaceCollections(): LengthAwarePaginator
    {
        return DB::table('collections')->join('stores', 'stores.id', '=', 'collections.store_id')
            ->where('collections.status', CollectionStatus::Published->value)
            ->where('stores.publication_status', StorePublicationStatus::Published->value)
            ->select('collections.name', 'collections.slug', 'stores.slug as store_slug')
            ->orderBy('stores.slug')->orderBy('collections.slug')->paginate(25);
    }

    public function getMarketplaceCollection(string $storeSlug, string $slug): object
    {
        return DB::table('collections')->join('stores', 'stores.id', '=', 'collections.store_id')
            ->where('collections.status', CollectionStatus::Published->value)
            ->where('stores.publication_status', StorePublicationStatus::Published->value)
            ->where('stores.slug', $storeSlug)->where('collections.slug', $slug)
            ->firstOrFail(['collections.name', 'collections.slug', 'stores.slug as store_slug']);
    }

    public function getStoreCollections(string $storeId): LengthAwarePaginator
    {
        return DB::table('collections')->where('store_id', $storeId)->where('status', '!=', CollectionStatus::Archived->value)
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(25);
    }

    public function createStoreCollection(string $storeId, string $name): array
    {
        return DB::transaction(function () use ($storeId, $name): array {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $id = (string) Str::uuid();
            $base = Str::slug($name) ?: $id;
            $slug = $base;
            $suffix = 1;
            while (DB::table('collections')->where('store_id', $storeId)->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$suffix++;
            }
            DB::table('collections')->insert([
                'id' => $id, 'store_id' => $storeId, 'name' => $name, 'slug' => $slug,
                'status' => CollectionStatus::Draft->value, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return ['id' => $id, 'name' => $name, 'slug' => $slug, 'status' => CollectionStatus::Draft->value];
        });
    }

    public function updateStoreCollection(string $storeId, string $collectionId, string $name, bool $published, array $productIds): array
    {
        return DB::transaction(function () use ($storeId, $collectionId, $name, $published, $productIds): array {
            $collection = $this->lockCollection($storeId, $collectionId);
            $count = DB::table('products')->where('store_id', $storeId)->whereIn('id', $productIds)->count();
            if ($count !== count($productIds)) {
                throw new CollectionProductUnavailableException;
            }
            $status = $published ? CollectionStatus::Published : CollectionStatus::Draft;
            DB::table('collections')->where('store_id', $storeId)->where('id', $collectionId)
                ->update(['name' => $name, 'status' => $status->value, 'updated_at' => now()]);
            DB::table('collection_products')->where('store_id', $storeId)->where('collection_id', $collectionId)->delete();
            foreach ($productIds as $position => $productId) {
                DB::table('collection_products')->insert([
                    'id' => (string) Str::uuid(), 'store_id' => $storeId, 'collection_id' => $collectionId,
                    'product_id' => $productId, 'position' => $position,
                ]);
            }

            return ['id' => $collectionId, 'name' => $name, 'slug' => $collection->slug,
                'status' => $status->value, 'productIds' => $productIds];
        });
    }

    public function archiveStoreCollection(string $storeId, string $collectionId): void
    {
        DB::transaction(function () use ($storeId, $collectionId): void {
            $this->lockCollection($storeId, $collectionId);
            DB::table('collections')->where('store_id', $storeId)->where('id', $collectionId)
                ->update(['status' => CollectionStatus::Archived->value, 'updated_at' => now()]);
        });
    }

    private function lockCollection(string $storeId, string $id): object
    {
        $collection = DB::table('collections')->where('store_id', $storeId)->where('id', $id)->lockForUpdate()->firstOrFail();
        if ($collection->status === CollectionStatus::Archived->value) {
            throw new CollectionArchivedException;
        }

        return $collection;
    }
}
