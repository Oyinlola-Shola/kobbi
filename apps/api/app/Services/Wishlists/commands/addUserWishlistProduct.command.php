<?php

declare(strict_types=1);

namespace App\Services\Wishlists\Commands;

use App\Interfaces\WishlistRepositoryInterface;

final readonly class AddUserWishlistProductCommand
{
    public function __construct(private WishlistRepositoryInterface $wishlist) {}

    public function addUserWishlistProduct(string $userId, string $productId): void
    {
        $this->wishlist->addUserWishlistProduct($userId, $productId);
    }
}
