<?php

declare(strict_types=1);

namespace App\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\CursorPaginator;
use App\Services\Products\Dtos\PublicStoreProductFilters;

interface PublicCatalogueRepositoryInterface
{
    public function listPublishedStoreProducts(string $storeSlug, PublicStoreProductFilters $filters): Collection;

    public function findCartProducts(array $productIds): Collection;

    public function getPublicStore(string $slug): array;

    public function getPublicProduct(string $storeSlug, string $productSlug): array;

    public function getCatalogIndex(): array;

    public function searchSuggestions(string $query, ?string $storeSlug): array;

    public function listDeals(): Collection;

    public function listHomeProducts(): Collection;

    public function paginateDiscoveryFeed(?string $userId, int $perPage): CursorPaginator;

    public function getCategoryPage(string $slug): array;
}
