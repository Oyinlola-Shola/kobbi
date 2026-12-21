<?php

declare(strict_types=1);

namespace App\Services\Deliveries\Queries;

use App\Interfaces\DeliveryRepositoryInterface;

final readonly class GetStoreDeliveriesQuery
{
    public function __construct(private DeliveryRepositoryInterface $deliveries) {}

    public function getStoreDeliveries(string $storeId): array
    {
        return $this->deliveries->getStoreDeliveries($storeId);
    }
}
