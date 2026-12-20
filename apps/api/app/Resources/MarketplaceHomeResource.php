<?php

declare(strict_types=1);

namespace App\Resources;

use App\Constants\CatalogueLimits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MarketplaceHomeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $groups = $this->resource->groupBy('category_id')->map(function ($products) use ($request): array {
            $category = $products->first()->category;
            $summaries = PublicProductSummaryResource::collection($products->take(CatalogueLimits::HOME_PRODUCTS_PER_CATEGORY))->resolve($request);

            return [
                'categorySlug' => $category->slug,
                'categoryName' => $category->name,
                'featuredImageUrl' => $summaries[0]['imageUrl'],
                'products' => $summaries,
            ];
        })->values()->all();

        return [
            'heroSlides' => [],
            'trendingStores' => [],
            'categoryProductGroups' => $groups,
            'categoryStoreRail' => null,
            'spotlightGroups' => [],
            'discoverHeadlineImages' => collect($groups)->take(CatalogueLimits::HOME_HEADLINE_IMAGE_LIMIT)
                ->map(fn (array $group): array => ['imageUrl' => $group['featuredImageUrl'], 'description' => $group['categoryName']])->all(),
            'curatedCollections' => [],
        ];
    }
}
