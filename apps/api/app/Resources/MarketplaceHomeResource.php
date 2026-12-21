<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MarketplaceHomeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $preview = static fn (array $entry): array => ['store' => new MarketplaceStoreResource($entry['store']),
            'previewProducts' => MarketplaceProductResource::collection($entry['previewProducts'])];
        $rail = $this->resource['categoryStoreRail'];

        return [
            'heroSlides' => $this->resource['heroSlides'],
            'trendingStores' => array_map($preview, $this->resource['trendingStores']),
            'categoryProductGroups' => array_map(static fn (array $group): array => [
                'categorySlug' => $group['categorySlug'], 'categoryName' => $group['categoryName'],
                'featuredImageUrl' => $group['featuredImageUrl'], 'products' => MarketplaceProductResource::collection($group['products']),
            ], $this->resource['categoryProductGroups']),
            'categoryStoreRail' => $rail === null ? null : ['categorySlug' => $rail['categorySlug'],
                'categoryName' => $rail['categoryName'], 'stores' => array_map($preview, $rail['stores'])],
            'spotlightGroups' => $this->resource['spotlightGroups'],
            'discoverHeadlineImages' => $this->resource['discoverHeadlineImages'],
            'curatedCollections' => $this->resource['curatedCollections'],
        ];
    }
}
