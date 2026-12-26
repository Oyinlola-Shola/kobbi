<?php

declare(strict_types=1);

namespace App\Services\Orders\Queries;

use App\Interfaces\OrderRepositoryInterface;
use App\Models\User;
use App\Models\MarketplaceOrder;

final readonly class GetStoreOrderQuery
{
    public function __construct(private OrderRepositoryInterface $repository) {}

    public function getStoreOrder(User $user, string $storeId, string $orderId): MarketplaceOrder
    {
        return $this->repository->storeOrder($user, $storeId, $orderId);
    }
}
