<?php

declare(strict_types=1);

namespace App\Services\Orders\Queries;

use App\Interfaces\OrderRepositoryInterface;
use App\Models\User;
use App\Models\MarketplaceOrder;

final readonly class GetBuyerOrderQuery
{
    public function __construct(private OrderRepositoryInterface $repository) {}

    public function getBuyerOrder(User $user, string $orderId): MarketplaceOrder
    {
        return $this->repository->buyerOrder($user, $orderId);
    }
}
