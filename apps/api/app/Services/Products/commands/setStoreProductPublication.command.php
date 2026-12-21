<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Enums\ProductStatus;
use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;

final readonly class SetStoreProductPublicationCommand
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function setStoreProductPublication(string $storeId, string $productId, bool $published): Product
    {
        return $this->products->changeStoreProductStatus($storeId, $productId, $published ? ProductStatus::Published : ProductStatus::Draft);
    }
}
