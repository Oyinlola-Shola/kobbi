<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;

final readonly class UpdateStoreProductCommand
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function updateStoreProduct(string $storeId, string $productId, array $data): Product
    {
        return $this->products->updateStoreProduct(
            $storeId,
            $productId,
            $data['name'],
            $data['description'],
            $data['price']['amountMinor'],
            $data['price']['currency'],
            $data['compareAtMinor'] ?? null,
        );
    }
}
