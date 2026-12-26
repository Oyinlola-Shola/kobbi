<?php

declare(strict_types=1);

namespace App\Services\Orders\Queries;

use App\Interfaces\OrderRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListStoreOrdersQuery
{
    public function __construct(private OrderRepositoryInterface $repository) {}

    public function listStoreOrders(User $user, string $storeId, int $perPage): CursorPaginator
    {
        return $this->repository->storeOrders($user, $storeId, $perPage);
    }
}
