<?php

declare(strict_types=1);

namespace App\Services\Deliveries\Queries;

use App\Interfaces\DeliveryRepositoryInterface;

final readonly class GetBuyerTrackingQuery
{
    public function __construct(private DeliveryRepositoryInterface $deliveries) {}

    public function getBuyerTracking(string $userId, string $orderId): array
    {
        return $this->deliveries->getBuyerTracking($userId, $orderId);
    }
}
