<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\CatalogueLimits;
use App\Enums\CollectionStatus;
use App\Enums\StorePublicationStatus;
use App\Interfaces\DiscoveryCurationRepositoryInterface;
use App\Models\Collection as StoreCollection;
use App\Models\Store;
use Illuminate\Database\Eloquent\Collection;

final class EloquentDiscoveryCurationRepository implements DiscoveryCurationRepositoryInterface
{
    public function listPublishedCollections(): Collection
    {
        return StoreCollection::query()->where('status', CollectionStatus::Published->value)
            ->whereIn('store_id', Store::query()->select('id')->where('publication_status', StorePublicationStatus::Published->value))
            ->with(['products' => fn ($products) => $products->select('products.id', 'products.store_id')
                ->orderBy('collection_products.sort_order')])
            ->orderByDesc('created_at')->orderBy('id')->limit(CatalogueLimits::HOME_COLLECTION_LIMIT)->get();
    }
}
