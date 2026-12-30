<?php

declare(strict_types=1);

namespace App\Services\Carts\Queries;

use App\Interfaces\BuyerCartRepositoryInterface;
use App\Models\User;
use App\Models\Cart;

final readonly class GetBuyerCartQuery
{
    public function __construct(private BuyerCartRepositoryInterface $repository) {}

    public function getBuyerCart(User $user, string $storeId): Cart
    {
        return $this->repository->getCart($user, $storeId);
    }
}
