<?php

declare(strict_types=1);

namespace App\Services\Reviews\Queries;

use App\Interfaces\ProductReviewRepositoryInterface;

final readonly class GetProductReviewsQuery
{
    public function __construct(private ProductReviewRepositoryInterface $reviews) {}

    public function getProductReviews(string $productId): array
    {
        return $this->reviews->getProductReviews($productId);
    }
}
