<?php

declare(strict_types=1);

namespace App\Services\Orders\Queries;

use App\Interfaces\OrderRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListProductCommerceHistoryQuery
{
    public function __construct(private OrderRepositoryInterface $orders) {}

    public function listProductCommerceHistory(User $actor, string $storeId, string $productId, int $perPage): CursorPaginator
    {
        return $this->orders->productOrders($actor, $storeId, $productId, $perPage);
    }
}
