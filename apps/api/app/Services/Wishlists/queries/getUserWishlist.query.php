<?php

declare(strict_types=1);

namespace App\Services\Wishlists\Queries;

use App\Interfaces\WishlistRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetUserWishlistQuery
{
    public function __construct(private WishlistRepositoryInterface $wishlist) {}

    public function getUserWishlist(string $userId): LengthAwarePaginator
    {
        return $this->wishlist->getUserWishlist($userId);
    }
}
