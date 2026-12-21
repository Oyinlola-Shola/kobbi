<?php

declare(strict_types=1);

namespace App\Services\Discovery\Queries;

use App\Constants\CatalogueLimits;
use App\Interfaces\DiscoveryCurationRepositoryInterface;
use App\Interfaces\PublicCatalogueRepositoryInterface;

final readonly class GetMarketplaceHomeQuery
{
    public function __construct(
        private PublicCatalogueRepositoryInterface $catalogue,
        private DiscoveryCurationRepositoryInterface $curation,
    ) {
    }

    public function getMarketplaceHome(): array
    {
        $collections = $this->curation->listPublishedCollections();
        $ids = $collections->flatMap(fn ($collection) => $collection->products
            ->where('store_id', $collection->store_id)->pluck('id'))->unique()->values()->all();
        $eligible = $this->catalogue->findCartProducts($ids)->keyBy('id');
        $curated = [];
        foreach ($collections as $collection) {
            $products = $collection->products->where('store_id', $collection->store_id)
                ->map(fn ($product) => $eligible->get($product->id))->filter()
                ->take(CatalogueLimits::HOME_COLLECTION_PRODUCT_LIMIT)->values();
            if ($products->isNotEmpty()) {
                $curated[] = ['collection' => $collection, 'products' => $products];
            }
        }

        $stores = $this->curation->listRankedStores();
        $storeProductIds = $this->curation->listStoreProductIds($stores->pluck('id')->all())->pluck('id')->all();
        $storeProducts = $this->catalogue->findCartProducts($storeProductIds)->groupBy('store_id');
        $previews = [];
        foreach ($stores as $store) {
            $products = $storeProducts->get($store->id)?->take(CatalogueLimits::HOME_STORE_PREVIEW_LIMIT);
            if ($products?->isNotEmpty()) {
                $previews[] = ['storePage' => $this->catalogue->getPublicStore($store->slug), 'products' => $products];
            }
        }

        return ['storePreviews' => $previews, 'products' => $this->catalogue->listHomeProducts(), 'collections' => $curated];
    }
}
