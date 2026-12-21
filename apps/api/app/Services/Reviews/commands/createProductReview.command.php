<?php

declare(strict_types=1);

namespace App\Services\Reviews\Commands;

use App\Interfaces\ProductReviewRepositoryInterface;

final readonly class CreateProductReviewCommand
{
    public function __construct(private ProductReviewRepositoryInterface $reviews) {}

    public function createProductReview(string $userId, string $productId, int $rating, string $body): array
    {
        return $this->reviews->createProductReview($userId, $productId, $rating, $body);
    }
}
