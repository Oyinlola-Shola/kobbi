<?php

declare(strict_types=1);

namespace App\Services\Reviews\Commands;

use App\Enums\ProductReviewStatus;
use App\Interfaces\ProductReviewRepositoryInterface;

final readonly class ModerateProductReviewCommand
{
    public function __construct(private ProductReviewRepositoryInterface $reviews) {}

    public function moderateProductReview(string $reviewId, string $actorId, ProductReviewStatus $status, string $reason): array
    {
        return $this->reviews->moderateProductReview($reviewId, $actorId, $status, $reason);
    }
}
