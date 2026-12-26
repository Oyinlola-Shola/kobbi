<?php

declare(strict_types=1);

namespace App\Services\Orders\Commands;

use App\Constants\MaintenanceLimits;
use App\Enums\OrderStatus;
use App\Interfaces\OrderRepositoryInterface;

final readonly class ExpireUnpaidOrdersCommand
{
    public function __construct(private OrderRepositoryInterface $orders) {}

    public function expireUnpaidOrders(): int
    {
        return $this->orders->transaction(function (): int {
            $orders = $this->orders->expiredOrders(MaintenanceLimits::DEFAULT_BATCH_SIZE);
            foreach ($orders as $order) {
                $this->orders->transition($order, OrderStatus::Expired, null);
            }

            return count($orders);
        });
    }
}
