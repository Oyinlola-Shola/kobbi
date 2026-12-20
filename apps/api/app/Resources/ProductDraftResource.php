<?php

declare(strict_types=1);

namespace App\Resources;

use App\Interfaces\MediaStorageInterface;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductDraftResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->resource;
        assert($product instanceof Product);
        $variant = $product->variants->firstWhere('is_default', true) ?? $product->variants->first();
        $storage = app(MediaStorageInterface::class);

        return [
            'id' => $product->id,
            'storeId' => $product->store_id,
            'name' => $product->name,
            'description' => $product->description,
            'slug' => $product->slug,
            'status' => $product->status->value,
            'categoryId' => $product->category_id,
            'brandId' => $product->brand_id,
            'attributes' => $product->attributeValues->map(fn ($attributeValue): array => [
                'attributeId' => $attributeValue->attribute_id,
                'key' => $attributeValue->attribute->key,
                'value' => $attributeValue->value,
            ])->values()->all(),
            'price' => $variant ? ['amountMinor' => $variant->price_minor, 'currency' => $variant->currency] : null,
            'quantity' => $variant?->inventoryItem?->quantity_on_hand,
            'variants' => $product->variants->map(fn ($productVariant): array => [
                'id' => $productVariant->id,
                'name' => $productVariant->name,
                'sku' => $productVariant->sku,
                'price' => ['amountMinor' => $productVariant->price_minor, 'currency' => $productVariant->currency],
                'compareAtPriceMinor' => $productVariant->compare_at_price_minor,
                'isDefault' => $productVariant->is_default,
                'status' => $productVariant->status->value,
                'quantity' => $productVariant->inventoryItem?->quantity_on_hand,
            ])->values()->all(),
            'photoUrls' => $product->images->map(fn ($image) => $storage->getPublicMediaUrl($image->mediaFile->object_key))->all(),
        ];
    }
}
