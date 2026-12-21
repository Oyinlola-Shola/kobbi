<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\Product;
use App\Models\User;
use App\Services\ProductVariants\Dtos\CreateProductVariantData;
use App\Services\ProductVariants\Dtos\UpdateProductVariantData;

interface ProductVariantRepositoryInterface
{
    public function addDraftProductVariant(User $user, string $storeId, string $productId, CreateProductVariantData $data): Product;

    public function updateDraftProductVariant(User $user, string $storeId, string $productId, string $variantId, UpdateProductVariantData $data): Product;

    public function archiveDraftProductVariant(User $user, string $storeId, string $productId, string $variantId): Product;
}
