<?php

declare(strict_types=1);

namespace App\Interfaces;

interface DeliveryRepositoryInterface
{
    public function createDelivery(string $storeId, string $orderId, string $carrier, string $trackingNumber): array;

    public function markDeliveryDelivered(string $storeId, string $deliveryId): array;

    public function getStoreDeliveries(string $storeId): array;

    public function getBuyerTracking(string $userId, string $orderId): array;
}
