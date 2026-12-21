<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\MarketplaceProductRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetMarketplaceStoreProductsQuery
{
    public function __construct(private MarketplaceProductRepositoryInterface $products, private MediaStorageInterface $storage) {}

    public function getMarketplaceStoreProducts(string $storeSlug, array $filters): LengthAwarePaginator
    {
        $page = $this->products->getMarketplaceStoreProducts($storeSlug, $filters);
        $page->getCollection()->transform(function (object $product): object {
            $product->image_url = $product->image_key === null ? null : $this->storage->getPublicMediaUrl($product->image_key);

            return $product;
        });

        return $page;
    }
}
