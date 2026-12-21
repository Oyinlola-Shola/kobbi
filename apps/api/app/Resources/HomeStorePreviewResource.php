<?php

declare(strict_types=1);

namespace App\Resources;

use App\Constants\StoreCardPresentation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class HomeStorePreviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = (new PublicStoreProfileResource($this->resource['storePage']))->resolve($request);
        $products = PublicProductSummaryResource::collection($this->resource['products'])->resolve($request);

        return [
            'store' => [
                'slug' => $profile['slug'], 'name' => $profile['name'], 'tagline' => '',
                'coverImageUrl' => $profile['coverImageUrl'] ?? $products[0]['imageUrl'],
                'cardColor' => StoreCardPresentation::CARD_COLOR, 'pageColor' => StoreCardPresentation::PAGE_COLOR,
                'glassColor' => StoreCardPresentation::GLASS_COLOR, 'wordmarkStyle' => StoreCardPresentation::WORDMARK_STYLE,
                'rating' => null, 'reviewCount' => null, 'appearance' => $profile['appearance'],
            ],
            'previewProducts' => $products,
        ];
    }
}
