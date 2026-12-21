<?php

declare(strict_types=1);

namespace App\Services\Checkouts\Commands;

use App\Interfaces\CheckoutRepositoryInterface;

final readonly class CheckoutStoreCartCommand
{
    public function __construct(private CheckoutRepositoryInterface $checkout) {}

    public function checkoutStoreCart(string $userId, array $data): array
    {
        return $this->checkout->checkoutUserCart(
            $userId, $data['cartId'], $data['deliveryOptionId'], $data['deliveryAddressId'], hash('sha256', $data['idempotencyKey']),
        );
    }
}
