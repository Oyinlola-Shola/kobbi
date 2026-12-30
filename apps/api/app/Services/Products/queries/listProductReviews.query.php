<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\ProductReviewRepositoryInterface;

final readonly class ListProductReviewsQuery
{
    public function __construct(private ProductReviewRepositoryInterface $repository) {}

    public function listProductReviews(string $productId, int $perPage): array
    {
        return $this->repository->listPublished($productId, $perPage);
    }
}
