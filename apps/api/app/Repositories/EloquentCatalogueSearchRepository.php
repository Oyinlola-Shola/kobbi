<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\ProductVariantStatus;
use App\Enums\StoreProductSortOrder;
use App\Interfaces\CatalogueSearchRepositoryInterface;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class EloquentCatalogueSearchRepository implements CatalogueSearchRepositoryInterface
{
    public function searchPublicProducts(array $filters): LengthAwarePaginator
    {
        $query = PublicCatalogueProducts::eligible();
        $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($filters['q'])).'%';
        $query->where(fn ($products) => $products->where('name', 'ilike', $pattern)
            ->orWhere('description', 'ilike', $pattern));
        $this->applyFilters($query, $filters);
        $this->applyOrder($query, StoreProductSortOrder::from($filters['sort'] ?? StoreProductSortOrder::Newest->value), $filters['currency'] ?? null);

        return PublicCatalogueProducts::withRelations($query, false)
            ->paginate($filters['perPage'] ?? PaginationLimits::DEFAULT_PER_PAGE);
    }

    public function findComparableProducts(array $productIds): Collection
    {
        return PublicCatalogueProducts::withRelations(PublicCatalogueProducts::eligible()->whereIn('id', $productIds), false)
            ->with('attributeValues.attribute')->get();
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        foreach (['store' => 'store', 'category' => 'category', 'brand' => 'brand'] as $field => $relation) {
            if (isset($filters[$field])) {
                $query->whereHas($relation, fn ($related) => $related->where('slug', $filters[$field]));
            }
        }
        if (isset($filters['currency']) || isset($filters['minPriceMinor']) || isset($filters['maxPriceMinor'])
            || ($filters['inStock'] ?? false)) {
            $query->whereHas('variants', function ($variants) use ($filters): void {
                $variants->where('status', ProductVariantStatus::Active->value)->whereHas('inventoryItem');
                if (isset($filters['currency'])) {
                    $variants->where('currency', $filters['currency']);
                }
                if (isset($filters['minPriceMinor'])) {
                    $variants->where('price_minor', '>=', $filters['minPriceMinor']);
                }
                if (isset($filters['maxPriceMinor'])) {
                    $variants->where('price_minor', '<=', $filters['maxPriceMinor']);
                }
                if ($filters['inStock'] ?? false) {
                    $variants->whereHas('inventoryItem', fn ($inventory) => $inventory
                        ->whereColumn('quantity_on_hand', '>', 'quantity_reserved'));
                }
            });
        }
    }

    private function applyOrder(Builder $query, StoreProductSortOrder $sort, ?string $currency): void
    {
        if (in_array($sort, [StoreProductSortOrder::Newest, StoreProductSortOrder::Featured], true)) {
            $query->orderByDesc('published_at')->orderBy('id');
            return;
        }
        $price = ProductVariant::query()->select('price_minor')->whereColumn('product_id', 'products.id')
            ->where('status', ProductVariantStatus::Active->value)->where('currency', $currency)
            ->whereHas('inventoryItem')->orderBy('price_minor')->limit(1);
        $query->orderBy($price, $sort === StoreProductSortOrder::PriceAscending ? 'asc' : 'desc')->orderBy('products.id');
    }
}
