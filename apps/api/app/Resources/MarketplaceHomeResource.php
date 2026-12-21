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
        $groups = $this->resource['products']->groupBy('category_id')->map(function ($products) use ($request): array {
            $category = $products->first()->category;
            $summaries = PublicProductSummaryResource::collection($products->take(CatalogueLimits::HOME_PRODUCTS_PER_CATEGORY))->resolve($request);

            return [
                'categorySlug' => $category->slug,
                'categoryName' => $category->name,
                'featuredImageUrl' => $summaries[0]['imageUrl'],
                'products' => $summaries,
            ];
        })->values()->all();
        $curated = (new HomeCurationResource($this->resource['collections']))->resolve($request);

        return [
            'heroSlides' => array_slice($curated['heroSlides'], 0, CatalogueLimits::HOME_HERO_LIMIT),
            'trendingStores' => collect($this->resource['storePreviews'])->map(fn ($entry) =>
                (new HomeStorePreviewResource($entry))->resolve($request))->all(),
            'categoryProductGroups' => $groups,
            'categoryStoreRail' => (new HomeCategoryStoreRailResource($this->resource))->resolve($request),
            'spotlightGroups' => $curated['spotlightGroups'],
            'discoverHeadlineImages' => collect($groups)->take(CatalogueLimits::HOME_HEADLINE_IMAGE_LIMIT)
                ->map(fn (array $group): array => ['imageUrl' => $group['featuredImageUrl'], 'description' => $group['categoryName']])->all(),
            'curatedCollections' => $curated['collections'],
        ];
    }
}
