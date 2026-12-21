<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\ProductRepositoryInterface;

final readonly class GetStoreProductVariantsQuery
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function getStoreProductVariants(string $storeId, string $productId): array
    {
        return $this->products->getStoreProductVariants($storeId, $productId);
    }
}
