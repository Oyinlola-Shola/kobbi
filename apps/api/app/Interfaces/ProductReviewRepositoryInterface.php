<?php

declare(strict_types=1);

namespace App\Interfaces;

interface ProductReviewRepositoryInterface
{
    public function moderateProductReview(string $reviewId, string $actorId, \App\Enums\ProductReviewStatus $status, string $reason): array;

    public function getProductReviews(string $productId): array;

    public function createProductReview(string $userId, string $productId, int $rating, string $body): array;
}
