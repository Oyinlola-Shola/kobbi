<?php

declare(strict_types=1);

namespace App\Interfaces;

interface ProductImageRepositoryInterface
{
    public function replaceStoreProductImages(string $storeId, string $productId, array $mediaFileIds): array;
}
