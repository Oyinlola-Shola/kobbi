<?php

declare(strict_types=1);

namespace App\Services\Carts\Commands;

use App\Interfaces\CartRepositoryInterface;

final readonly class RemoveUserCartItemCommand
{
    public function __construct(private CartRepositoryInterface $carts) {}

    public function removeUserCartItem(string $userId, string $storeId, string $variantId): void
    {
        $this->carts->removeUserCartItem($userId, $storeId, $variantId);
    }
}
