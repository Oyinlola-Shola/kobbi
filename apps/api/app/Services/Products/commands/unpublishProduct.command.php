<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductPublicationRepositoryInterface;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;

final readonly class UnpublishProductCommand
{
    public function __construct(private ProductPublicationRepositoryInterface $productRepository)
    {
    }

    public function unpublishProduct(User $user, string $storeId, string $productId): Product
    {
        return $this->productRepository->changeProductStatus($user, $storeId, $productId, ProductStatus::Draft);
    }
}
