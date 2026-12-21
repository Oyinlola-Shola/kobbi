<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\MarketplaceProductRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetMarketplaceProductsQuery
{
    public function __construct(private MarketplaceProductRepositoryInterface $products, private MediaStorageInterface $storage) {}

    public function getMarketplaceProducts(?string $storeSlug, ?string $search = null, ?string $categorySlug = null, ?string $collectionSlug = null): LengthAwarePaginator
    {
        $products = $this->products->getMarketplaceProducts($storeSlug, $search, $categorySlug, $collectionSlug);
        $products->getCollection()->transform(function (object $product): object {
            $product->image_url = $product->image_key === null ? null : $this->storage->getPublicMediaUrl($product->image_key);

            return $product;
        });

        return $products;
    }
}
