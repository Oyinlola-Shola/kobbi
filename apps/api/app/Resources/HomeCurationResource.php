<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class HomeCurationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $entries = collect($this->resource)->map(function (array $entry) use ($request): array {
            $collection = $entry['collection'];
            $products = PublicProductSummaryResource::collection($entry['products'])->resolve($request);
            $storeSlug = $entry['products']->first()->store->slug;

            return [
                'slug' => $storeSlug.'/'.$collection->slug,
                'href' => '/stores/'.$storeSlug,
                'title' => $collection->name,
                'description' => $collection->description ?? '',
                'imageUrl' => $products[0]['imageUrl'],
                'thumbnailUrls' => array_column($products, 'imageUrl'),
                'products' => $products,
            ];
        });

        return [
            'heroSlides' => $entries->map(fn ($entry) => [
                'id' => $entry['slug'], 'headline' => $entry['title'], 'supportingText' => $entry['description'],
                'imageUrl' => $entry['imageUrl'], 'callToActionLabel' => 'View store',
                'callToActionHref' => $entry['href'], 'callToActionTone' => 'brand',
            ])->all(),
            'spotlightGroups' => $entries->map(fn ($entry) => [
                'curationSlug' => $entry['slug'], 'curationHref' => $entry['href'],
                'curationTitle' => $entry['title'], 'curationImageUrl' => $entry['imageUrl'],
                'products' => $entry['products'],
            ])->all(),
            'collections' => $entries->map(fn ($entry) => collect($entry)->except('products')->all())->all(),
        ];
    }
}
