<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductComparisonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->resource;

        return [
            'product' => (new PublicProductSummaryResource($product))->resolve($request),
            'attributes' => $product->attributeValues->filter(fn ($value) => $value->attribute?->is_active)
                ->map(fn ($value): array => ['key' => $value->attribute->key, 'name' => $value->attribute->name,
                    'value' => $value->value])->values()->all(),
            'variants' => $product->variants->map(fn ($variant): array => [
                'id' => $variant->id, 'name' => $variant->name,
                'price' => ['amountMinor' => $variant->price_minor, 'currency' => $variant->currency],
                'isInStock' => $variant->inventoryItem->quantity_on_hand > $variant->inventoryItem->quantity_reserved,
            ])->values()->all(),
        ];
    }
}
