<?php

declare(strict_types=1);

namespace App\Interfaces;

interface StockReservationRepositoryInterface
{
    public function consumeOrderStockReservations(string $storeId, string $orderId, string $buyerId): void;
}
