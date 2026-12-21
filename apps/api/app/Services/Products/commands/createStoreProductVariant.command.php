<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductRepositoryInterface;

final readonly class CreateStoreProductVariantCommand
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function createStoreProductVariant(string $storeId, string $productId, string $name): array
    {
        return $this->products->createStoreProductVariant($storeId, $productId, $name);
    }
}
