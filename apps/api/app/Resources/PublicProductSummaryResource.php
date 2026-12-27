<?php

declare(strict_types=1);

namespace App\Resources;

use App\Interfaces\MediaStorageInterface;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PublicProductSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->resource;
        assert($product instanceof Product);
        $variant = $product->variants->sortBy('price_minor')->first();
        $image = $product->images->first();
        $storage = app(MediaStorageInterface::class);

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'title' => $product->name,
            'imageUrl' => $storage->getPublicMediaUrl($image->mediaFile->object_key),
            'storeSlug' => $product->store->slug,
            'storeName' => $product->store->name,
            'categorySlug' => $product->category?->slug,
            'price' => ['amountMinor' => $variant->price_minor, 'currency' => $variant->currency],
            'compareAtPrice' => $variant->compare_at_price_minor === null ? null
                : ['amountMinor' => $variant->compare_at_price_minor, 'currency' => $variant->currency],
            'discountLabel' => null,
            'rating' => $product->reviews_avg_rating === null ? null : round((float) $product->reviews_avg_rating, 2),
            'reviewCount' => (int) $product->reviews_count,
            'isSponsored' => false,
            'isInStock' => $product->variants->contains(fn ($item): bool =>
                $item->inventoryItem->quantity_on_hand > $item->inventoryItem->quantity_reserved),
        ];
    }
}
