<?php

declare(strict_types=1);

namespace App\Resources;

use App\Interfaces\MediaStorageInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PublicProductDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->resource['product'];
        $storage = app(MediaStorageInterface::class);
        $summary = (new PublicProductSummaryResource($product))->resolve($request);
        $detail = $summary + [
            'description' => $product->description,
            'galleryImageUrls' => $product->images->map(fn ($image): string =>
                $storage->getPublicMediaUrl($image->mediaFile->object_key))->all(),
            'variants' => $product->variants->map(fn ($variant): array => [
                'id' => $variant->id, 'name' => $variant->name, 'isDefault' => $variant->is_default,
                'price' => ['amountMinor' => $variant->price_minor, 'currency' => $variant->currency],
                'compareAtPrice' => $variant->compare_at_price_minor === null ? null
                    : ['amountMinor' => $variant->compare_at_price_minor, 'currency' => $variant->currency],
                'isInStock' => $variant->inventoryItem->quantity_on_hand > $variant->inventoryItem->quantity_reserved,
            ])->values()->all(),
            'demandLabel' => null, 'highlights' => [], 'reviews' => [], 'reviewMediaUrls' => [], 'ratingDistribution' => [],
        ];

        return [
            'product' => $detail,
            'store' => (new PublicStoreProfileResource($this->resource['storePage']))->resolve($request),
            'recommendations' => PublicProductSummaryResource::collection($this->resource['related'])->resolve($request),
            'categorySlug' => $product->category?->slug,
            'categoryName' => $product->category?->name,
        ];
    }
}
