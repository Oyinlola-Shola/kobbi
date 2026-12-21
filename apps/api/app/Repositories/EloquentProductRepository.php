<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\InventoryLimits;
use App\Enums\ProductStatus;
use App\Errors\CategoryUnavailableException;
use App\Errors\ProductNotDraftException;
use App\Errors\ProductPublicationRequirementsException;
use App\Errors\VariantHasStockException;
use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentProductRepository implements ProductRepositoryInterface
{
    public function replaceStoreProductCategories(string $storeId, string $productId, array $categoryIds): void
    {
        DB::transaction(function () use ($storeId, $productId, $categoryIds): void {
            $product = Product::query()->where('store_id', $storeId)->whereKey($productId)->lockForUpdate()->firstOrFail();
            if ($product->status !== ProductStatus::Draft) {
                throw new ProductNotDraftException;
            }
            $count = DB::table('categories')->where('is_active', true)->whereIn('id', $categoryIds)->count();
            if ($count !== count($categoryIds)) {
                throw new CategoryUnavailableException;
            }
            DB::table('product_categories')->where('store_id', $storeId)->where('product_id', $productId)->delete();
            foreach ($categoryIds as $categoryId) {
                DB::table('product_categories')->insert([
                    'id' => (string) Str::uuid(), 'store_id' => $storeId, 'product_id' => $productId, 'category_id' => $categoryId,
                ]);
            }
        });
    }

    public function archiveStoreProductVariant(string $storeId, string $productId, string $variantId): void
    {
        DB::transaction(function () use ($storeId, $productId, $variantId): void {
            $product = Product::query()->where('store_id', $storeId)->whereKey($productId)->lockForUpdate()->firstOrFail();
            if ($product->status !== ProductStatus::Draft) {
                throw new ProductNotDraftException;
            }
            $variant = DB::table('product_variants')->where('store_id', $storeId)->where('product_id', $productId)
                ->whereNull('archived_at')->where('id', $variantId)->lockForUpdate()->firstOrFail();
            $item = DB::table('inventory_items')->where('store_id', $storeId)->where('product_variant_id', $variantId)
                ->lockForUpdate()->firstOrFail();
            if ((int) $item->quantity_on_hand !== 0 || (int) $item->quantity_reserved !== 0) {
                throw new VariantHasStockException;
            }
            DB::table('product_variants')->where('store_id', $storeId)->where('id', $variant->id)
                ->update(['archived_at' => now(), 'updated_at' => now()]);
        });
    }

    public function createStoreProductVariant(string $storeId, string $productId, string $name): array
    {
        return DB::transaction(function () use ($storeId, $productId, $name): array {
            $product = Product::query()->where('store_id', $storeId)->whereKey($productId)->lockForUpdate()->firstOrFail();
            if ($product->status !== ProductStatus::Draft) {
                throw new ProductNotDraftException;
            }
            $variantId = (string) Str::uuid();
            DB::table('product_variants')->insert([
                'id' => $variantId, 'store_id' => $storeId, 'product_id' => $productId,
                'name' => $name, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('inventory_items')->insert([
                'id' => (string) Str::uuid(), 'store_id' => $storeId, 'product_variant_id' => $variantId,
                'quantity_on_hand' => 0, 'quantity_reserved' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return ['id' => $variantId, 'name' => $name];
        });
    }

    public function updateStoreProductVariant(string $storeId, string $productId, string $variantId, string $name): array
    {
        return DB::transaction(function () use ($storeId, $productId, $variantId, $name): array {
            $product = Product::query()->where('store_id', $storeId)->whereKey($productId)->lockForUpdate()->firstOrFail();
            if ($product->status !== ProductStatus::Draft) {
                throw new ProductNotDraftException;
            }
            $variant = DB::table('product_variants')->whereNull('archived_at')->where('store_id', $storeId)
                ->where('product_id', $productId)->where('id', $variantId)->lockForUpdate()->firstOrFail();
            DB::table('product_variants')->where('store_id', $storeId)->where('id', $variant->id)
                ->update(['name' => $name, 'updated_at' => now()]);

            return ['id' => $variantId, 'name' => $name];
        });
    }

    public function getStoreProduct(string $storeId, string $productId): Product
    {
        return Product::query()->where('store_id', $storeId)->whereKey($productId)->firstOrFail();
    }

    public function getStoreProductVariants(string $storeId, string $productId): array
    {
        $this->getStoreProduct($storeId, $productId);

        return DB::table('product_variants')->whereNull('archived_at')->where('store_id', $storeId)->where('product_id', $productId)
            ->orderBy('created_at')->orderBy('id')->get()->map(static fn ($variant): array => [
                'id' => $variant->id, 'name' => $variant->name,
            ])->all();
    }

    public function changeStoreProductStatus(string $storeId, string $productId, ProductStatus $status): Product
    {
        return DB::transaction(function () use ($storeId, $productId, $status): Product {
            $product = Product::query()->where('store_id', $storeId)->whereKey($productId)->lockForUpdate()->firstOrFail();
            if ($product->status === ProductStatus::Archived && $status !== ProductStatus::Archived) {
                throw new ProductNotDraftException;
            }
            if ($status === ProductStatus::Published) {
                $hasImages = DB::table('product_images')->where('store_id', $storeId)->where('product_id', $productId)->exists();
                if ($product->price_minor <= 0 || ! $hasImages) {
                    throw new ProductPublicationRequirementsException;
                }
            }
            $product->status = $status;
            $product->save();

            return $product;
        });
    }

    public function getStoreProducts(string $storeId, int $perPage): LengthAwarePaginator
    {
        return Product::query()->where('store_id', $storeId)->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);
    }

    public function createStoreProduct(string $storeId, string $name, string $description, int $priceMinor, string $currency, ?int $compareAtMinor = null): Product
    {
        return DB::transaction(function () use ($storeId, $name, $description, $priceMinor, $currency, $compareAtMinor): Product {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $slug = $this->createUniqueSlug($storeId, $name);

            $product = Product::query()->create([
                'store_id' => $storeId,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'price_minor' => $priceMinor,
                'compare_at_minor' => $compareAtMinor,
                'currency' => $currency,
                'status' => ProductStatus::Draft,
            ]);
            $variantId = (string) Str::uuid();
            DB::table('product_variants')->insert([
                'id' => $variantId, 'store_id' => $storeId, 'product_id' => $product->id,
                'name' => InventoryLimits::DEFAULT_VARIANT_NAME, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('inventory_items')->insert([
                'id' => (string) Str::uuid(), 'store_id' => $storeId, 'product_variant_id' => $variantId,
                'quantity_on_hand' => 0, 'quantity_reserved' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $product;
        });
    }

    public function updateStoreProduct(string $storeId, string $productId, string $name, string $description, int $priceMinor, string $currency, ?int $compareAtMinor = null): Product
    {
        return DB::transaction(function () use ($storeId, $productId, $name, $description, $priceMinor, $currency, $compareAtMinor): Product {
            $product = Product::query()->where('store_id', $storeId)->whereKey($productId)->lockForUpdate()->firstOrFail();
            if ($product->status !== ProductStatus::Draft) {
                throw new ProductNotDraftException;
            }
            $product->fill(['name' => $name, 'description' => $description, 'price_minor' => $priceMinor,
                'compare_at_minor' => $compareAtMinor, 'currency' => $currency]);
            $product->save();

            return $product;
        });
    }

    private function createUniqueSlug(string $storeId, string $name): string
    {
        $base = Str::slug($name) ?: (string) Str::uuid();
        $slug = $base;
        $suffix = 1;
        while (Product::query()->where('store_id', $storeId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
