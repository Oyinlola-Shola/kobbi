<?php

declare(strict_types=1);

namespace App\Services\Orders\Commands;

use App\Constants\MaintenanceLimits;
use App\Enums\OrderStatus;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Errors\RequestConflictException;
use App\Services\Inventory\Commands\ReleaseStockReservationCommand;

final readonly class ExpireUnpaidOrdersCommand
{
    public function __construct(private OrderRepositoryInterface $orders, private UserRepositoryInterface $users,
        private ReleaseStockReservationCommand $release) {}

    public function expireUnpaidOrders(): int
    {
        return $this->orders->transaction(function (): int {
            $orders = $this->orders->expiredOrders(MaintenanceLimits::DEFAULT_BATCH_SIZE);
            foreach ($orders as $order) {
                $buyer = $this->users->findUserById($order->buyer_user_id) ?? throw new RequestConflictException();
                foreach ($order->items as $item) {
                    $this->release->releaseStockReservation($buyer, $order->store_id, 'order:'.$order->id.':'.$item->variant_id);
                }
                $this->orders->transition($order, OrderStatus::Expired, null);
            }

            return count($orders);
        });
    }
}
