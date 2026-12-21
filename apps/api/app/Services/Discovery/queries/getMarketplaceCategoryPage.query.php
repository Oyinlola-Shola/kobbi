<?php

declare(strict_types=1);

namespace App\Services\Discovery\Queries;

use App\Services\Products\Queries\GetMarketplaceProductsQuery;

final readonly class GetMarketplaceCategoryPageQuery
{
    public function __construct(private GetMarketplaceCategoryQuery $category, private GetMarketplaceProductsQuery $products) {}

    public function getMarketplaceCategoryPage(string $slug): array
    {
        return ['category' => $this->category->getMarketplaceCategory($slug),
            'products' => $this->products->getMarketplaceProducts(null, null, $slug)];
    }
}
