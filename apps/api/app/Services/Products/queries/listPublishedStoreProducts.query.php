<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\PublicCatalogueRepositoryInterface;
use App\Services\Products\Dtos\PublicStoreProductFilters;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListPublishedStoreProductsQuery
{
    public function __construct(private PublicCatalogueRepositoryInterface $catalogueRepository)
    {
    }

    public function listPublishedStoreProducts(string $storeSlug, PublicStoreProductFilters $filters): Collection
    {
        return $this->catalogueRepository->listPublishedStoreProducts($storeSlug, $filters);
    }
}
