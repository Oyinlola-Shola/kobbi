<?php

declare(strict_types=1);

namespace App\Services\Carts\Commands;

use App\Interfaces\BuyerCartRepositoryInterface;
use App\Models\User;
use App\Models\Cart;

final readonly class SetBuyerCartItemCommand
{
    public function __construct(private BuyerCartRepositoryInterface $repository) {}

    public function setBuyerCartItem(User $user, string $storeId, string $variantId, int $quantity): Cart
    {
        return $this->repository->setItem($user, $storeId, $variantId, $quantity);
    }
}
