<?php

declare(strict_types=1);

namespace App\Services\StockMovements\Commands;

use App\Interfaces\StockReservationRepositoryInterface;

final readonly class ConsumeOrderStockReservationsCommand
{
    public function __construct(private StockReservationRepositoryInterface $reservations) {}

    public function consumeOrderStockReservations(string $storeId, string $orderId, string $buyerId): void
    {
        $this->reservations->consumeOrderStockReservations($storeId, $orderId, $buyerId);
    }
}
