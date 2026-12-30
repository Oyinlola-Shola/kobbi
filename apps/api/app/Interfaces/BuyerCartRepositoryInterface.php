<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface BuyerCartRepositoryInterface
{
    public function listCarts(User $user): Collection;

    public function getCart(User $user, string $storeId): Cart;

    public function setItem(User $user, string $storeId, string $variantId, int $quantity): Cart;

    public function updateItem(User $user, string $storeId, string $itemId, int $quantity): Cart;

    public function deleteCart(User $user, string $storeId): void;

    public function removeItem(User $user, string $storeId, string $itemId): Cart;
}
