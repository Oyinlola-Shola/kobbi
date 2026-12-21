<?php

declare(strict_types=1);

namespace App\Services\Deliveries\Commands;

use App\Interfaces\DeliveryRepositoryInterface;

final readonly class MarkDeliveryDeliveredCommand
{
    public function __construct(private DeliveryRepositoryInterface $deliveries) {}

    public function markDeliveryDelivered(string $storeId, string $deliveryId): array
    {
        return $this->deliveries->markDeliveryDelivered($storeId, $deliveryId);
    }
}
