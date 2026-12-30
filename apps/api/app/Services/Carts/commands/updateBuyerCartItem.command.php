<?php

declare(strict_types=1);

namespace App\Services\Carts\Commands;

use App\Interfaces\BuyerCartRepositoryInterface;
use App\Models\User;
use App\Models\Cart;

final readonly class UpdateBuyerCartItemCommand
{
    public function __construct(private BuyerCartRepositoryInterface $repository) {}

    public function updateBuyerCartItem(User $user, string $storeId, string $itemId, int $quantity): Cart
    {
        return $this->repository->updateItem($user, $storeId, $itemId, $quantity);
    }
}
