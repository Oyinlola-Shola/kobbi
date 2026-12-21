<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductRepositoryInterface;

final readonly class UpdateStoreProductVariantCommand
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function updateStoreProductVariant(string $storeId, string $productId, string $variantId, string $name): array
    {
        return $this->products->updateStoreProductVariant($storeId, $productId, $variantId, $name);
    }
}
