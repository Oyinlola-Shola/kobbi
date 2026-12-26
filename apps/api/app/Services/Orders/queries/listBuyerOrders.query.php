<?php

declare(strict_types=1);

namespace App\Services\Orders\Queries;

use App\Interfaces\OrderRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListBuyerOrdersQuery
{
    public function __construct(private OrderRepositoryInterface $repository) {}

    public function listBuyerOrders(User $user, int $perPage): CursorPaginator
    {
        return $this->repository->buyerOrders($user, $perPage);
    }
}
