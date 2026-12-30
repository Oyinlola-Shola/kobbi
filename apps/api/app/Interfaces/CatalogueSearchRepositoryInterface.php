<?php

declare(strict_types=1);

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CatalogueSearchRepositoryInterface
{
    public function searchPublicProducts(array $filters): LengthAwarePaginator;

    public function findComparableProducts(array $productIds): Collection;
}
