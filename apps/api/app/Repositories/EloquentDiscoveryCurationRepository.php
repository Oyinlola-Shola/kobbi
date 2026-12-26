<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\CatalogueLimits;
use App\Enums\CollectionStatus;
use App\Enums\StorePublicationStatus;
use App\Interfaces\DiscoveryCurationRepositoryInterface;
use App\Models\Collection as StoreCollection;
use App\Models\Store;
use App\Models\Product;
use App\Enums\ProductStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

final class EloquentDiscoveryCurationRepository implements DiscoveryCurationRepositoryInterface
{
    public function listStoreProductIds(array $storeIds): Collection
    {
        return Product::query()->whereIn('store_id', $storeIds)->where('status', ProductStatus::Published->value)
            ->orderByDesc('published_at')->orderBy('id')->get(['id', 'store_id']);
    }

    public function listRankedStores(): Collection
    {
        return PublicStoreVisibility::apply(Store::query())->where('publication_status', StorePublicationStatus::Published->value)
            ->whereExists(fn ($query) => $query->select(DB::raw(1))->from('discovery_store_follows')
                ->whereColumn('store_id', 'stores.id'))
            ->select('stores.*')->selectSub(DB::table('discovery_store_follows')->selectRaw('count(*)')
                ->whereColumn('store_id', 'stores.id'), 'follow_count')
            ->orderByDesc('follow_count')->orderBy('stores.id')->limit(CatalogueLimits::HOME_COLLECTION_LIMIT)->get();
    }

    public function listPublishedCollections(): Collection
    {
        return StoreCollection::query()->where('status', CollectionStatus::Published->value)
            ->whereIn('store_id', PublicStoreVisibility::apply(Store::query())->select('id')->where('publication_status', StorePublicationStatus::Published->value))
            ->with(['products' => fn ($products) => $products->select('products.id', 'products.store_id')
                ->orderBy('collection_products.sort_order')])
            ->orderByDesc('created_at')->orderBy('id')->limit(CatalogueLimits::HOME_COLLECTION_LIMIT)->get();
    }
}
