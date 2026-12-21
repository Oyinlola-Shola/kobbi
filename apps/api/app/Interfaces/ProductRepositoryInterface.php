<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface
{
    public function replaceStoreProductCategories(string $storeId, string $productId, array $categoryIds): void;

    public function archiveStoreProductVariant(string $storeId, string $productId, string $variantId): void;

    public function createStoreProductVariant(string $storeId, string $productId, string $name): array;

    public function updateStoreProductVariant(string $storeId, string $productId, string $variantId, string $name): array;

    public function getStoreProduct(string $storeId, string $productId): Product;

    public function getStoreProductVariants(string $storeId, string $productId): array;

    public function changeStoreProductStatus(string $storeId, string $productId, ProductStatus $status): Product;

    public function getStoreProducts(string $storeId, int $perPage): LengthAwarePaginator;

    public function createStoreProduct(string $storeId, string $name, string $description, int $priceMinor, string $currency, ?int $compareAtMinor = null): Product;

    public function updateStoreProduct(string $storeId, string $productId, string $name, string $description, int $priceMinor, string $currency, ?int $compareAtMinor = null): Product;
}
