<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductRepositoryInterface;

final readonly class ArchiveStoreProductVariantCommand
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function archiveStoreProductVariant(string $storeId, string $productId, string $variantId): void
    {
        $this->products->archiveStoreProductVariant($storeId, $productId, $variantId);
    }
}
