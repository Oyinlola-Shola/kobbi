<?php

declare(strict_types=1);

namespace App\Services\ProductVariants\Commands;

use App\Interfaces\ProductVariantRepositoryInterface;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductVariants\Dtos\UpdateProductVariantData;

final readonly class UpdateProductVariantCommand
{
    public function __construct(private ProductVariantRepositoryInterface $productVariantRepository)
    {
    }

    public function updateProductVariant(User $user, string $storeId, string $productId, string $variantId, UpdateProductVariantData $data): Product
    {
        return $this->productVariantRepository->updateDraftProductVariant($user, $storeId, $productId, $variantId, $data);
    }
}
