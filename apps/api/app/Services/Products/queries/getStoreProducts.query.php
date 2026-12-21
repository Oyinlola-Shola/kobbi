<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetStoreProductsQuery
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function getStoreProducts(string $storeId, int $perPage): LengthAwarePaginator
    {
        return $this->products->getStoreProducts($storeId, $perPage);
    }
}
