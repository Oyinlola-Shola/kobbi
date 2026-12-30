<?php

declare(strict_types=1);

namespace App\Services\Carts\Queries;

use App\Interfaces\BuyerCartRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListBuyerCartsQuery
{
    public function __construct(private BuyerCartRepositoryInterface $repository) {}

    public function listBuyerCarts(User $user): Collection
    {
        return $this->repository->listCarts($user);
    }
}
