<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\CatalogueSearchLimits;
use App\Constants\DiscoveryFeedLimits;
use App\Constants\CatalogueLimits;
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
use App\Models\Collection as StoreCollection;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Services\Products\Dtos\PublicStoreProductFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\CursorPaginator;

final class EloquentPublicCatalogueRepository implements PublicCatalogueRepositoryInterface
{
    public function listPublishedStoreProducts(string $storeSlug, PublicStoreProductFilters $filters): Collection
    {
        $store = Store::query()->where('slug', $storeSlug)
            ->where('publication_status', StorePublicationStatus::Published->value)->firstOrFail();

        $products = $this->withPublicRelations($this->eligibleProducts()->where('store_id', $store->id), $filters->isOnSaleOnly);
        $this->applyProductFilters($products, $filters);
        return $this->orderProducts($products, $filters->sortOrder)->get();
    }

    public function listDeals(): Collection
    {
        $products = $this->eligibleProducts()->whereHas('variants', fn ($variants) => $variants
            ->where('status', ProductVariantStatus::Active->value)->whereColumn('compare_at_price_minor', '>', 'price_minor'));

        return $this->withPublicRelations($products, true)->orderByDesc('published_at')->orderBy('id')->get();
    }

    public function paginateDiscoveryFeed(?string $userId, int $perPage): CursorPaginator
    {
        $ranked = $this->eligibleProducts()->select('products.*');
        if ($userId !== null) {
            $ranked->selectRaw(
                'CASE WHEN EXISTS (SELECT 1 FROM discovery_store_follows WHERE user_id = ? AND store_id = products.store_id) THEN ? ELSE 0 END
                + CASE WHEN EXISTS (SELECT 1 FROM discovery_search_activities
                JOIN discovery_preferences ON discovery_preferences.user_id = discovery_search_activities.user_id
                WHERE discovery_search_activities.user_id = ? AND discovery_preferences.search_opt_in = true
                AND discovery_search_activities.created_at >= ? AND strpos(lower(products.name), discovery_search_activities.term) > 0)
                THEN ? ELSE 0 END AS feed_score',
                [$userId, DiscoveryFeedLimits::FOLLOW_SCORE, $userId, now()->subDays(DiscoveryFeedLimits::SEARCH_RETENTION_DAYS), DiscoveryFeedLimits::SEARCH_SCORE],
            );
        } else {
            $ranked->selectRaw('0 AS feed_score');
        }
        $products = Product::query()->fromSub($ranked, 'products')->select('products.*')
            ->orderByDesc('feed_score')->orderByDesc('created_at')->orderByDesc('id');

        return $this->withPublicRelations($products, false)->cursorPaginate($perPage);
    }

    public function findCartProducts(array $productIds): Collection
    {
        return $this->withPublicRelations($this->eligibleProducts()->whereIn('id', $productIds), false)->get();
    }

    public function getPublicStore(string $slug): array
    {
        $store = Store::query()->where('slug', $slug)
            ->where('publication_status', StorePublicationStatus::Published->value)
            ->with(['coverMediaFile' => fn ($media) => $media->where('visibility', MediaVisibility::Public->value)
                ->where('status', MediaFileStatus::Uploaded->value)->where('purpose', MediaPurpose::StoreCover->value)])
            ->firstOrFail();
        $collections = StoreCollection::query()->where('store_id', $store->id)
            ->where('status', CollectionStatus::Published->value)->orderBy('name')->orderBy('id')->get();

        return ['store' => $store, 'collections' => $collections];
    }

    public function getPublicProduct(string $storeSlug, string $productSlug): array
    {
        $product = $this->withPublicRelations($this->eligibleProducts(), false)
            ->where('slug', $productSlug)->whereHas('store', fn ($store) => $store->where('slug', $storeSlug))
            ->firstOrFail();
        $related = $this->eligibleProducts()->where('id', '!=', $product->id)
            ->where('store_id', $product->store_id);
        if ($product->category_id !== null) {
            $related->where('category_id', $product->category_id);
        }
        $related = $this->withPublicRelations($related, false)->orderByDesc('published_at')
            ->orderBy('id')->limit(CatalogueLimits::RELATED_PRODUCT_LIMIT)->get();

        return ['product' => $product, 'related' => $related, 'storePage' => $this->getPublicStore($storeSlug)];
    }

    public function listHomeProducts(): Collection
    {
        $products = $this->eligibleProducts()->whereHas('category', fn ($category) => $category->where('is_active', true))
            ->orderByDesc('published_at')->orderBy('id')->limit(CatalogueLimits::HOME_PRODUCT_LIMIT);

        return $this->withPublicRelations($products, false)->get();
    }

    public function getCategoryPage(string $slug): array
    {
        $category = Category::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $children = Category::query()->where('parent_id', $category->id)->where('is_active', true)->orderBy('name')->get();
        $categoryIds = [$category->id];
        $parentIds = $children->pluck('id')->all();
        while ($parentIds !== []) {
            $categoryIds = array_merge($categoryIds, $parentIds);
            $parentIds = Category::query()->whereIn('parent_id', $parentIds)->where('is_active', true)
                ->whereNotIn('id', $categoryIds)->pluck('id')->all();
        }
        $products = $this->eligibleProducts()->whereIn('category_id', $categoryIds)
            ->where('published_at', '>=', now()->subDays(CatalogueLimits::CATEGORY_NEW_PRODUCT_DAYS))
            ->orderByDesc('published_at')->orderBy('id')->limit(CatalogueLimits::CATEGORY_PAGE_PRODUCT_LIMIT);

        return ['category' => $category, 'children' => $children, 'newProducts' => $this->withPublicRelations($products, false)->get()];
    }

    private function withPublicRelations(Builder $products, bool $saleOnly): Builder
    {
        return $products->with([
                'store', 'category',
                'images' => fn ($query) => $query->whereHas('mediaFile', fn ($mediaQuery) => $mediaQuery
                    ->where('purpose', MediaPurpose::ProductImage->value)
                    ->where('visibility', MediaVisibility::Public->value)
                    ->where('status', MediaFileStatus::Uploaded->value))
                    ->orderBy('sort_order')->with('mediaFile'),
                'variants' => fn ($query) => $query->where('status', ProductVariantStatus::Active->value)->whereHas('inventoryItem')
                    ->when($saleOnly, fn ($variants) => $variants->whereColumn('compare_at_price_minor', '>', 'price_minor'))
                    ->with('inventoryItem'),
            ]);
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

    public function searchSuggestions(string $query, ?string $storeSlug): array
    {
        $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($query)).'%';
        $products = $this->eligibleProducts()->where('name', 'ilike', $pattern)
            ->with(['store', 'images' => fn ($images) => $images->whereHas('mediaFile', fn ($media) => $media
                ->where('purpose', MediaPurpose::ProductImage->value)->where('visibility', MediaVisibility::Public->value)
                ->where('status', MediaFileStatus::Uploaded->value))->with('mediaFile')])
            ->orderBy('name')->orderBy('id')->limit(CatalogueSearchLimits::SUGGESTIONS_PER_KIND);
        if ($storeSlug !== null) {
            $products->whereHas('store', fn ($store) => $store->where('slug', $storeSlug));
            return ['categories' => [], 'stores' => [], 'products' => $products->get()];
        }
        $categories = Category::query()->where('is_active', true)->where('name', 'ilike', $pattern)
            ->orderBy('name')->orderBy('id')->limit(CatalogueSearchLimits::SUGGESTIONS_PER_KIND)->get();
        $stores = Store::query()->where('publication_status', StorePublicationStatus::Published->value)
            ->where('name', 'ilike', $pattern)->with(['coverMediaFile' => fn ($media) => $media
                ->where('visibility', MediaVisibility::Public->value)->where('status', MediaFileStatus::Uploaded->value)
                ->where('purpose', MediaPurpose::StoreCover->value)])
            ->orderBy('name')->orderBy('id')->limit(CatalogueSearchLimits::SUGGESTIONS_PER_KIND)->get();

        return ['categories' => $categories, 'stores' => $stores, 'products' => $products->get()];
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
            $products->whereHas('variants', fn ($variants) => $variants
                ->where('status', ProductVariantStatus::Active->value)->whereColumn('compare_at_price_minor', '>', 'price_minor'));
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
