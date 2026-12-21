<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StoreProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->resource;
        assert($product instanceof Product);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'price' => ['amountMinor' => $product->price_minor, 'currency' => $product->currency],
            'compareAtMinor' => $product->compare_at_minor,
            'status' => $product->status->value,
            'createdAt' => $product->created_at?->toIso8601String(),
            'updatedAt' => $product->updated_at?->toIso8601String(),
        ];
    }
}
