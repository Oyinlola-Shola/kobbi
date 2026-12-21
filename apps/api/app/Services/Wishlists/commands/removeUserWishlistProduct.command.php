<?php

declare(strict_types=1);

namespace App\Services\Wishlists\Commands;

use App\Interfaces\WishlistRepositoryInterface;

final readonly class RemoveUserWishlistProductCommand
{
    public function __construct(private WishlistRepositoryInterface $wishlist) {}

    public function removeUserWishlistProduct(string $userId, string $productId): void
    {
        $this->wishlist->removeUserWishlistProduct($userId, $productId);
    }
}
