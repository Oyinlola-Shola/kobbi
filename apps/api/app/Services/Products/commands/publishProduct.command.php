<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductPublicationRepositoryInterface;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;

final readonly class PublishProductCommand
{
    public function __construct(private ProductPublicationRepositoryInterface $productRepository)
    {
    }

    public function publishProduct(User $user, string $storeId, string $productId): Product
    {
        return $this->productRepository->changeProductStatus($user, $storeId, $productId, ProductStatus::Published);
    }
}
