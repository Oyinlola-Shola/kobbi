<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\CatalogueSearchRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class SearchPublicProductsQuery
{
    public function __construct(private CatalogueSearchRepositoryInterface $repository) {}

    public function searchPublicProducts(array $filters): LengthAwarePaginator
    {
        return $this->repository->searchPublicProducts($filters);
    }
}
