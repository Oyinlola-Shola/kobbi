<?php

declare(strict_types=1);

namespace App\Services\ProductImages\Commands;

use App\Interfaces\ProductImageRepositoryInterface;

final readonly class ReplaceStoreProductImagesCommand
{
    public function __construct(private ProductImageRepositoryInterface $images) {}

    public function replaceStoreProductImages(string $storeId, string $productId, array $mediaFileIds): array
    {
        return $this->images->replaceStoreProductImages($storeId, $productId, $mediaFileIds);
    }
}
