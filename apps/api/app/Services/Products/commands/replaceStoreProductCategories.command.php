<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductRepositoryInterface;

final readonly class ReplaceStoreProductCategoriesCommand
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function replaceStoreProductCategories(string $storeId, string $productId, array $categoryIds): void
    {
        $this->products->replaceStoreProductCategories($storeId, $productId, $categoryIds);
    }
}
