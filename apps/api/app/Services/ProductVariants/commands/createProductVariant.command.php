<?php

declare(strict_types=1);

namespace App\Services\ProductVariants\Commands;

use App\Interfaces\ProductVariantRepositoryInterface;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductVariants\Dtos\CreateProductVariantData;

final readonly class CreateProductVariantCommand
{
    public function __construct(private ProductVariantRepositoryInterface $productVariantRepository)
    {
    }

    public function createProductVariant(User $user, string $storeId, string $productId, CreateProductVariantData $data): Product
    {
        return $this->productVariantRepository->addDraftProductVariant($user, $storeId, $productId, $data);
    }
}
