<?php

declare(strict_types=1);

namespace App\Services\Orders\Queries;

use App\Interfaces\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetBuyerOrdersQuery
{
    public function __construct(private OrderRepositoryInterface $orders) {}

    public function getBuyerOrders(string $userId): LengthAwarePaginator
    {
        return $this->orders->getBuyerOrders($userId);
    }
}
