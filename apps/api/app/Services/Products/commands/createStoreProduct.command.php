<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;

final readonly class CreateStoreProductCommand
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function createStoreProduct(string $storeId, array $data): Product
    {
        return $this->products->createStoreProduct(
            $storeId,
            $data['name'],
            $data['description'],
            $data['price']['amountMinor'],
            $data['price']['currency'],
            $data['compareAtMinor'] ?? null,
        );
    }
}
