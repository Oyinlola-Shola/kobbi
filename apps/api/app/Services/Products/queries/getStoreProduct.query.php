<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;

final readonly class GetStoreProductQuery
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function getStoreProduct(string $storeId, string $productId): Product
    {
        return $this->products->getStoreProduct($storeId, $productId);
    }
}
