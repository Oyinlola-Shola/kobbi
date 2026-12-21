<?php

declare(strict_types=1);

namespace App\Services\ProductVariants\Commands;

use App\Interfaces\ProductVariantRepositoryInterface;
use App\Models\Product;
use App\Models\User;

final readonly class ArchiveProductVariantCommand
{
    public function __construct(private ProductVariantRepositoryInterface $productVariantRepository)
    {
    }

    public function archiveProductVariant(User $user, string $storeId, string $productId, string $variantId): Product
    {
        return $this->productVariantRepository->archiveDraftProductVariant($user, $storeId, $productId, $variantId);
    }
}
