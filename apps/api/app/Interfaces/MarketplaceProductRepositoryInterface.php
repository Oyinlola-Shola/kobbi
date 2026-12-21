<?php

declare(strict_types=1);

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MarketplaceProductRepositoryInterface
{
    public function getMarketplaceStoreProducts(string $storeSlug, array $filters): LengthAwarePaginator;

    public function getMarketplaceProductBySlug(string $storeSlug, string $productSlug): object;

    public function getMarketplaceDeals(): LengthAwarePaginator;

    public function getMarketplaceDiscoveryFeed(): CursorPaginator;

    public function getMarketplaceProduct(string $productId): object;

    public function getMarketplaceProducts(?string $storeSlug, ?string $search = null, ?string $categorySlug = null, ?string $collectionSlug = null): LengthAwarePaginator;
}
