<?php

declare(strict_types=1);

namespace App\Services\Deliveries\Commands;

use App\Interfaces\DeliveryRepositoryInterface;

final readonly class CreateDeliveryCommand
{
    public function __construct(private DeliveryRepositoryInterface $deliveries) {}

    public function createDelivery(string $storeId, string $orderId, string $carrier, string $trackingNumber): array
    {
        return $this->deliveries->createDelivery($storeId, $orderId, $carrier, $trackingNumber);
    }
}
