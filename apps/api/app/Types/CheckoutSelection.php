<?php

declare(strict_types=1);

namespace App\Types;

final readonly class CheckoutSelection
{
    public function __construct(public string $cartId, public string $addressId, public string $deliveryOptionId, public string $idempotencyKey) {}
}
