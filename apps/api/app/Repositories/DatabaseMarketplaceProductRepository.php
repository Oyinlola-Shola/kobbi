<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\CollectionStatus;
use App\Enums\MediaFileStatus;
use App\Enums\MediaVisibility;
use App\Enums\ProductStatus;
use App\Enums\StoreProductSortOrder;
use App\Enums\StorePublicationStatus;
use App\Interfaces\MarketplaceProductRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DatabaseMarketplaceProductRepository implements MarketplaceProductRepositoryInterface
{
    public function getMarketplaceStoreProducts(string $storeSlug, array $filters): LengthAwarePaginator
    {
        $query = $this->publicProducts()->where('stores.slug', $storeSlug);
        if (isset($filters['collection'])) {
            $query->whereExists(function (Builder $query) use ($filters): void {
                $query->selectRaw('1')->from('collection_products')
                    ->join('collections', 'collections.id', '=', 'collection_products.collection_id')
                    ->whereColumn('collection_products.product_id', 'products.id')
                    ->whereColumn('collection_products.store_id', 'products.store_id')
                    ->where('collections.slug', $filters['collection'])->where('collections.status', CollectionStatus::Published->value);
            });
        }
        if ($filters['on_sale'] ?? false) {
            $query->whereColumn('products.compare_at_minor', '>', 'products.price_minor');
        }
        if ($filters['in_stock'] ?? false) {
            $query->whereExists(function (Builder $query): void {
                $query->selectRaw('1')->from('product_variants')->join('inventory_items', 'inventory_items.product_variant_id', '=', 'product_variants.id')
                    ->whereColumn('product_variants.product_id', 'products.id')->whereColumn('product_variants.store_id', 'products.store_id')
                    ->whereNull('product_variants.archived_at')->whereColumn('inventory_items.quantity_on_hand', '>', 'inventory_items.quantity_reserved');
            });
        }
        if (isset($filters['max_price_minor'])) {
            $query->where('products.price_minor', '<=', $filters['max_price_minor']);
        }
        $sort = StoreProductSortOrder::from($filters['sort'] ?? StoreProductSortOrder::Featured->value);
        if ($sort === StoreProductSortOrder::PriceAscending || $sort === StoreProductSortOrder::PriceDescending) {
            $query->orderBy('products.price_minor', $sort === StoreProductSortOrder::PriceAscending ? 'asc' : 'desc');
        } elseif ($sort === StoreProductSortOrder::Featured) {
            $query->orderByDesc('purchase_count')->orderByDesc('products.created_at');
        } else {
            $query->orderByDesc('products.created_at');
        }

        return $query->orderByDesc('products.id')->paginate(25);
    }

    public function getMarketplaceProductBySlug(string $storeSlug, string $productSlug): object
    {
        return $this->publicProducts()->where('stores.slug', $storeSlug)->where('products.slug', $productSlug)->firstOrFail();
    }

    public function getMarketplaceDeals(): LengthAwarePaginator
    {
        return $this->publicProducts()->whereColumn('products.compare_at_minor', '>', 'products.price_minor')
            ->orderByDesc('products.created_at')->orderByDesc('products.id')->paginate(25);
    }

    public function getMarketplaceDiscoveryFeed(): CursorPaginator
    {
        return $this->publicProducts()->addSelect('products.created_at')
            ->orderByDesc('products.created_at')->orderByDesc('products.id')->cursorPaginate(25);
    }

    public function getMarketplaceProduct(string $productId): object
    {
        return $this->publicProducts()->where('products.id', $productId)->firstOrFail();
    }

    public function getMarketplaceProducts(?string $storeSlug, ?string $search = null, ?string $categorySlug = null, ?string $collectionSlug = null): LengthAwarePaginator
    {
        return $this->publicProducts()->when($storeSlug !== null, fn (Builder $query) => $query->where('stores.slug', $storeSlug))
            ->when($collectionSlug !== null, function (Builder $query) use ($collectionSlug): void {
                $query->join('collection_products', function ($join): void {
                    $join->on('collection_products.product_id', '=', 'products.id')
                        ->on('collection_products.store_id', '=', 'products.store_id');
                })->join('collections', 'collections.id', '=', 'collection_products.collection_id')
                    ->where('collections.slug', $collectionSlug)
                    ->where('collections.status', CollectionStatus::Published->value)
                    ->orderBy('collection_products.position');
            })
            ->when($categorySlug !== null, function (Builder $query) use ($categorySlug): void {
                $query->whereExists(function (Builder $query) use ($categorySlug): void {
                    $query->selectRaw('1')->from('product_categories')
                        ->join('categories', 'categories.id', '=', 'product_categories.category_id')
                        ->whereColumn('product_categories.product_id', 'products.id')
                        ->whereColumn('product_categories.store_id', 'products.store_id')
                        ->where('categories.slug', $categorySlug)->where('categories.is_active', true);
                });
            })
            ->when($search !== null, function (Builder $query) use ($search): void {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw("LOWER(products.name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(products.description) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
                });
            })
            ->orderByDesc('products.created_at')->orderByDesc('products.id')->paginate(25);
    }

    private function publicProducts(): Builder
    {
        return DB::table('products')->join('stores', 'stores.id', '=', 'products.store_id')
            ->where('stores.publication_status', StorePublicationStatus::Published->value)
            ->where('products.status', ProductStatus::Published->value)
            ->select('products.id', 'products.name', 'products.slug', 'products.description', 'products.price_minor',
                'products.compare_at_minor', 'products.currency', 'stores.slug as store_slug', 'stores.name as store_name')
            ->selectSub(DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
                ->whereColumn('product_variants.product_id', 'products.id')->whereColumn('order_items.store_id', 'products.store_id')
                ->where('orders.status', \App\Enums\OrderStatus::Paid->value)->selectRaw('coalesce(sum(order_items.quantity), 0)'), 'purchase_count')
            ->selectSub(DB::table('product_categories')->join('categories', 'categories.id', '=', 'product_categories.category_id')
                ->whereColumn('product_categories.product_id', 'products.id')->whereColumn('product_categories.store_id', 'products.store_id')
                ->where('categories.is_active', true)->orderBy('categories.slug')->limit(1)->select('categories.slug'), 'category_slug')
            ->selectSub(DB::table('product_reviews')->whereColumn('product_reviews.product_id', 'products.id')
                ->where('product_reviews.status', \App\Enums\ProductReviewStatus::Published->value)->selectRaw('avg(rating)'), 'average_rating')
            ->selectSub(DB::table('product_reviews')->whereColumn('product_reviews.product_id', 'products.id')
                ->where('product_reviews.status', \App\Enums\ProductReviewStatus::Published->value)->selectRaw('count(*)'), 'review_count')
            ->selectSub(DB::table('product_images')->join('media_files', 'media_files.id', '=', 'product_images.media_file_id')
                ->whereColumn('product_images.product_id', 'products.id')->whereColumn('product_images.store_id', 'products.store_id')
                ->where('media_files.status', MediaFileStatus::Uploaded->value)
                ->where('media_files.visibility', MediaVisibility::Public->value)
                ->orderBy('product_images.position')->limit(1)->select('media_files.object_key'), 'image_key')
            ->selectSub(DB::table('inventory_items')->join('product_variants', 'product_variants.id', '=', 'inventory_items.product_variant_id')
                ->whereColumn('product_variants.product_id', 'products.id')->whereColumn('product_variants.store_id', 'products.store_id')
                ->whereNull('product_variants.archived_at')->whereColumn('quantity_on_hand', '>', 'quantity_reserved')
                ->selectRaw('count(*)'), 'available_variants');
    }
}
