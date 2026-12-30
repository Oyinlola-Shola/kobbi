<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductReviewRepositoryInterface
{
    public function listPublished(string $productId, int $perPage): array;

    public function save(User $buyer, string $productId, ?string $reviewId, int $rating, string $body): ProductReview;
}
