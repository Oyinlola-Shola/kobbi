<?php

declare(strict_types=1);

namespace App\Services\Carts\Commands;

use App\Interfaces\BuyerCartRepositoryInterface;
use App\Models\User;

final readonly class DeleteBuyerCartCommand
{
    public function __construct(private BuyerCartRepositoryInterface $repository) {}

    public function deleteBuyerCart(User $user, string $storeId): void
    {
        $this->repository->deleteCart($user, $storeId);
    }
}
