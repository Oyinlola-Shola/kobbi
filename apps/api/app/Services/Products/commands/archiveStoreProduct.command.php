<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Enums\ProductStatus;
use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;

final readonly class ArchiveStoreProductCommand
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function archiveStoreProduct(string $storeId, string $productId): Product
    {
        return $this->products->changeStoreProductStatus($storeId, $productId, ProductStatus::Archived);
    }
}
