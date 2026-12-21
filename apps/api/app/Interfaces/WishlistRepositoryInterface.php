<?php

declare(strict_types=1);

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface WishlistRepositoryInterface
{
    public function getUserWishlist(string $userId): LengthAwarePaginator;

    public function addUserWishlistProduct(string $userId, string $productId): void;

    public function removeUserWishlistProduct(string $userId, string $productId): void;
}
