<?php

declare(strict_types=1);

namespace App\Services\Collections\Queries;

use App\Services\Products\Queries\GetMarketplaceProductsQuery;

final readonly class GetMarketplaceCollectionPageQuery
{
    public function __construct(private GetMarketplaceCollectionQuery $collection, private GetMarketplaceProductsQuery $products) {}

    public function getMarketplaceCollectionPage(string $storeSlug, string $slug): array
    {
        return ['collection' => $this->collection->getMarketplaceCollection($storeSlug, $slug),
            'products' => $this->products->getMarketplaceProducts($storeSlug, null, null, $slug)];
    }
}
