<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class HomeCategoryStoreRailResource extends JsonResource
{
    public function toArray(Request $request): array|null
    {
        foreach ($this->resource['products']->groupBy('category_id') as $categoryProducts) {
            $category = $categoryProducts->first()->category;
            $stores = collect($this->resource['storePreviews'])->map(function (array $entry) use ($category, $request): ?array {
                $products = $entry['products']->where('category_id', $category->id)->values();
                if ($products->isEmpty()) {
                    return null;
                }
                $entry['products'] = $products;

                return (new HomeStorePreviewResource($entry))->resolve($request);
            })->filter()->values()->all();

            if ($stores !== []) {
                return ['categorySlug' => $category->slug, 'categoryName' => $category->name, 'stores' => $stores];
            }
        }

        return null;
    }
}
