<?php

declare(strict_types=1);

namespace App\Services\Carts\Commands;

use App\Interfaces\BuyerCartRepositoryInterface;
use App\Models\User;
use App\Models\Cart;

final readonly class RemoveBuyerCartItemCommand
{
    public function __construct(private BuyerCartRepositoryInterface $repository) {}

    public function removeBuyerCartItem(User $user, string $storeId, string $itemId): Cart
    {
        return $this->repository->removeItem($user, $storeId, $itemId);
    }
}
