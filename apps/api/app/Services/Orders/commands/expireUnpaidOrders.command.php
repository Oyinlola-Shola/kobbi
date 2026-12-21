<?php

declare(strict_types=1);

namespace App\Services\Orders\Commands;

use App\Configs\CheckoutConfiguration;
use App\Interfaces\OrderRepositoryInterface;

final readonly class ExpireUnpaidOrdersCommand
{
    public function __construct(private OrderRepositoryInterface $orders, private CheckoutConfiguration $configuration) {}

    public function expireUnpaidOrders(): int
    {
        return $this->orders->expireUnpaidOrders($this->configuration->unpaidOrderExpiryMinutes());
    }
}
