<?php

declare(strict_types=1);

namespace App\Services\Discovery\Queries;

use App\Interfaces\MarketplaceIndexRepositoryInterface;
use App\Services\Products\Queries\GetMarketplaceProductsQuery;
use App\Services\Stores\Queries\GetMarketplaceStoreQuery;

final readonly class GetMarketplaceHomeQuery
{
    public function __construct(
        private MarketplaceIndexRepositoryInterface $index,
        private GetMarketplaceProductsQuery $products,
        private GetMarketplaceStoreQuery $stores,
    ) {}

    public function getMarketplaceHome(): array
    {
        $groups = [];
        $rail = null;
        foreach (array_slice($this->index->getMarketplaceCategories(), 0, 6) as $category) {
            $products = $this->products->getMarketplaceProducts(null, null, $category->slug)->getCollection()->take(6);
            if ($products->isEmpty()) {
                continue;
            }
            $groups[] = ['categorySlug' => $category->slug, 'categoryName' => $category->name,
                'featuredImageUrl' => $products->first()->image_url, 'products' => $products];
            if ($rail === null) {
                $rail = ['categorySlug' => $category->slug, 'categoryName' => $category->name,
                    'stores' => $this->storePreviews($products->pluck('store_slug')->unique()->take(4)->all())];
            }
        }
        $trending = $this->storePreviews($this->index->getTrendingMarketplaceStoreSlugs());

        return ['heroSlides' => [], 'trendingStores' => $trending, 'categoryProductGroups' => $groups,
            'categoryStoreRail' => $rail, 'spotlightGroups' => [], 'discoverHeadlineImages' => [], 'curatedCollections' => []];
    }

    private function storePreviews(array $slugs): array
    {
        return array_map(fn (string $slug): array => ['store' => $this->stores->getMarketplaceStore($slug),
            'previewProducts' => $this->products->getMarketplaceProducts($slug)->getCollection()->take(4)], $slugs);
    }
}
