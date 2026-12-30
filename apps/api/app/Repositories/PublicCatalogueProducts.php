<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\MediaFileStatus;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Enums\ProductStatus;
use App\Enums\ProductVariantStatus;
use App\Enums\StorePublicationStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

final class PublicCatalogueProducts
{
    public static function eligible(): Builder
    {
        return Product::query()->where('status', ProductStatus::Published->value)
            ->whereHas('store', fn ($query) => PublicStoreVisibility::apply($query)->where('publication_status', StorePublicationStatus::Published->value))
            ->whereHas('variants', fn ($query) => $query->where('status', ProductVariantStatus::Active->value)
                ->whereHas('inventoryItem'))
            ->whereHas('images.mediaFile', fn ($query) => $query
                ->where('purpose', MediaPurpose::ProductImage->value)
                ->where('visibility', MediaVisibility::Public->value)
                ->where('status', MediaFileStatus::Uploaded->value));
    }

    public static function withRelations(Builder $products, bool $saleOnly): Builder
    {
        return $products->withCount('reviews')->withAvg('reviews', 'rating')->with([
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

}
