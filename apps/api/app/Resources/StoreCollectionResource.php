<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\Collection;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StoreCollectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $collection = $this->resource;
        assert($collection instanceof Collection);
        return [
            'id' => $collection->id,
            'storeId' => $collection->store_id,
            'name' => $collection->name,
            'slug' => $collection->slug,
            'description' => $collection->description,
            'status' => $collection->status->value,
            'products' => $collection->products->sortBy(fn (Product $product): int => (int) $product->pivot->sort_order)
                ->values()->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'status' => $product->status->value,
                ])->all(),
        ];
    }
}
