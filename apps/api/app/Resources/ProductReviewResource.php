<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\ProductReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $review = $this->resource;
        assert($review instanceof ProductReview);

        return ['id' => $review->id, 'productId' => $review->product_id, 'authorName' => $review->author->name,
            'rating' => $review->rating, 'body' => $review->body, 'verifiedPurchase' => true,
            'createdAt' => $review->created_at, 'updatedAt' => $review->updated_at];
    }
}
