<?php

declare(strict_types=1);

namespace App\Services\Products\Commands;

use App\Interfaces\ProductReviewRepositoryInterface;
use App\Models\ProductReview;
use App\Models\User;

final readonly class SaveProductReviewCommand
{
    public function __construct(private ProductReviewRepositoryInterface $repository) {}

    public function saveProductReview(User $buyer, string $productId, ?string $reviewId, int $rating, string $body): ProductReview
    {
        return $this->repository->save($buyer, $productId, $reviewId, $rating, $body);
    }
}
