<?php

declare(strict_types=1);

namespace App\Interfaces;

interface CartRepositoryInterface
{
    public function getUserCarts(string $userId): array;

    public function setUserCartItem(string $userId, string $storeId, string $variantId, int $quantity): void;

    public function removeUserCartItem(string $userId, string $storeId, string $variantId): void;
}
