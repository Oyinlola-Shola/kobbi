<?php

declare(strict_types=1);

namespace App\Services\Carts\Queries;

use App\Interfaces\CartRepositoryInterface;

final readonly class GetUserCartsQuery
{
    public function __construct(private CartRepositoryInterface $carts) {}

    public function getUserCarts(string $userId): array
    {
        return $this->carts->getUserCarts($userId);
    }
}
