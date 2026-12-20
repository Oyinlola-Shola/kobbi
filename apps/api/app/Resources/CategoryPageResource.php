<?php

declare(strict_types=1);

namespace App\Resources;

use App\Constants\CatalogueRouteConstants;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CategoryPageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $category = $this->resource['category'];
        $children = $this->resource['children'];

        return [
            'category' => [
                'id' => $category->id, 'parentId' => $category->parent_id, 'name' => $category->name,
                'slug' => $category->slug, 'href' => CatalogueRouteConstants::CATEGORY_PATH.$category->slug,
                'thumbnailUrl' => null, 'tileColor' => null, 'isCampaign' => false,
            ],
            'subcategoryPills' => $children->map(fn ($child): array => [
                'title' => $child->name, 'description' => null, 'imageUrl' => null,
                'href' => CatalogueRouteConstants::CATEGORY_PATH.$child->slug,
            ])->all(),
            'editorialTiles' => [], 'topRatedProducts' => [],
            'newThisWeekProducts' => PublicProductSummaryResource::collection($this->resource['newProducts'])->resolve($request),
            'collectionTiles' => [], 'spotlightStore' => null, 'bestsellerProducts' => [], 'curationTiles' => [],
        ];
    }
}
