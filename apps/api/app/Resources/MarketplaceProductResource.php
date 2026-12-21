<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MarketplaceProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->name,
            'description' => $this->description,
            'storeSlug' => $this->store_slug,
            'storeName' => $this->store_name,
            'imageUrl' => $this->image_url,
            'price' => ['amountMinor' => (int) $this->price_minor, 'currency' => $this->currency],
            'categorySlug' => $this->category_slug,
            'compareAtPrice' => isset($this->compare_at_minor) ? ['amountMinor' => (int) $this->compare_at_minor, 'currency' => $this->currency] : null,
            'discountLabel' => null,
            'rating' => $this->average_rating === null ? null : (float) $this->average_rating,
            'reviewCount' => (int) $this->review_count,
            'compareAtMinor' => isset($this->compare_at_minor) ? (int) $this->compare_at_minor : null,
            'isSponsored' => false,
            'isInStock' => (int) $this->available_variants > 0,
        ];
    }
}
