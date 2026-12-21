<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\MarketplaceProductRepositoryInterface;
use App\Interfaces\MediaStorageInterface;

final readonly class GetMarketplaceProductBySlugQuery
{
    public function __construct(private MarketplaceProductRepositoryInterface $products, private MediaStorageInterface $storage) {}

    public function getMarketplaceProductBySlug(string $storeSlug, string $productSlug): object
    {
        $product = $this->products->getMarketplaceProductBySlug($storeSlug, $productSlug);
        $product->image_url = $product->image_key === null ? null : $this->storage->getPublicMediaUrl($product->image_key);

        return $product;
    }
}
