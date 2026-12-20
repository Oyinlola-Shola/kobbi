<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\MediaFileStatus;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Enums\CollectionStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductVariantStatus;
use App\Enums\StoreProductSortOrder;
use App\Enums\StorePublicationStatus;
use App\Interfaces\PublicCatalogueRepositoryInterface;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Services\Products\Dtos\PublicStoreProductFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class EloquentPublicCatalogueRepository implements PublicCatalogueRepositoryInterface
{
    public function listPublishedStoreProducts(string $storeSlug, PublicStoreProductFilters $filters): Collection
    {
        $store = Store::query()->where('slug', $storeSlug)
            ->where('publication_status', StorePublicationStatus::Published->value)->firstOrFail();

        $products = $this->eligibleProducts()->where('store_id', $store->id)
            ->with([
                'store', 'category',
                'images' => fn ($query) => $query->whereHas('mediaFile', fn ($mediaQuery) => $mediaQuery
                    ->where('purpose', MediaPurpose::ProductImage->value)
                    ->where('visibility', MediaVisibility::Public->value)
                    ->where('status', MediaFileStatus::Uploaded->value))
                    ->orderBy('sort_order')->with('mediaFile'),
                'variants' => fn ($query) => $query->where('status', ProductVariantStatus::Active->value)->with('inventoryItem'),
            ]);
        $this->applyProductFilters($products, $filters);
        return $this->orderProducts($products, $filters->sortOrder)->get();
    }

    public function getCatalogIndex(): array
    {
        $stores = Store::query()->where('publication_status', StorePublicationStatus::Published->value)
            ->orderBy('slug')->pluck('slug')->all();
        $categories = Category::query()->where('is_active', true)->orderBy('slug')->pluck('slug')->all();
        $products = $this->eligibleProducts()->with('store:id,slug')->orderBy('store_id')->orderBy('slug')
            ->get(['id', 'store_id', 'slug'])->map(fn (Product $product): array => [
                'storeSlug' => $product->store->slug, 'productSlug' => $product->slug,
            ])->all();

        return ['storeSlugs' => $stores, 'products' => $products, 'categorySlugs' => $categories];
    }

    private function eligibleProducts(): Builder
    {
        return Product::query()->where('status', ProductStatus::Published->value)
            ->whereHas('store', fn ($query) => $query->where('publication_status', StorePublicationStatus::Published->value))
            ->whereHas('variants', fn ($query) => $query->where('status', ProductVariantStatus::Active->value)
                ->whereHas('inventoryItem'))
            ->whereHas('images.mediaFile', fn ($query) => $query
                ->where('purpose', MediaPurpose::ProductImage->value)
                ->where('visibility', MediaVisibility::Public->value)
                ->where('status', MediaFileStatus::Uploaded->value));
    }

    private function applyProductFilters(Builder $products, PublicStoreProductFilters $filters): void
    {
        if ($filters->maximumPriceMinor !== null) {
            $products->whereHas('variants', fn ($query) => $query
                ->where('status', ProductVariantStatus::Active->value)
                ->where('price_minor', '<=', $filters->maximumPriceMinor));
        }
        if ($filters->isInStockOnly) {
            $products->whereHas('variants', fn ($query) => $query
                ->where('status', ProductVariantStatus::Active->value)
                ->whereHas('inventoryItem', fn ($inventory) => $inventory
                    ->whereColumn('quantity_on_hand', '>', 'quantity_reserved')));
        }
        if ($filters->collectionSlug !== null) {
            $products->whereHas('collections', fn ($query) => $query
                ->where('slug', $filters->collectionSlug)->where('status', CollectionStatus::Published->value));
        }
        if ($filters->isOnSaleOnly) {
            $products->whereKey([]);
        }
    }

    private function orderProducts(Builder $products, StoreProductSortOrder $sortOrder): Builder
    {
        if (in_array($sortOrder, [StoreProductSortOrder::Featured, StoreProductSortOrder::Newest], true)) {
            return $products->orderByDesc('published_at')->orderBy('id');
        }
        $direction = $sortOrder === StoreProductSortOrder::PriceAscending ? 'asc' : 'desc';
        return $products->orderBy(
            ProductVariant::query()->select('price_minor')->whereColumn('product_id', 'products.id')
                ->where('status', ProductVariantStatus::Active->value)->orderBy('price_minor')->limit(1),
            $direction,
        )->orderBy('products.id');
    }
}
