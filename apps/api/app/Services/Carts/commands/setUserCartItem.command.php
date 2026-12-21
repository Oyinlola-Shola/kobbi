<?php

declare(strict_types=1);

namespace App\Services\Carts\Commands;

use App\Interfaces\CartRepositoryInterface;

final readonly class SetUserCartItemCommand
{
    public function __construct(private CartRepositoryInterface $carts) {}

    public function setUserCartItem(string $userId, string $storeId, string $variantId, int $quantity): void
    {
        $this->carts->setUserCartItem($userId, $storeId, $variantId, $quantity);
    }
}
