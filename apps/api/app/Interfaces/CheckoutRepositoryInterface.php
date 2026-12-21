<?php

declare(strict_types=1);

namespace App\Interfaces;

interface CheckoutRepositoryInterface
{
    public function checkoutUserCart(string $userId, string $cartId, string $shippingId, string $addressId, string $keyHash): array;
}
