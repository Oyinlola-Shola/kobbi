<?php

declare(strict_types=1);

namespace App\Services\Orders\Queries;

use App\Interfaces\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetStoreOrdersQuery
{
    public function __construct(private OrderRepositoryInterface $orders) {}

    public function getStoreOrders(string $storeId): LengthAwarePaginator
    {
        return $this->orders->getStoreOrders($storeId);
    }
}
