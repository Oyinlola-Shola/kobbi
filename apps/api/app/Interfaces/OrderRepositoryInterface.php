<?php

declare(strict_types=1);

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    public function getStoreOrders(string $storeId): LengthAwarePaginator;

    public function getStoreOrder(string $storeId, string $orderId): array;

    public function getBuyerOrders(string $userId): LengthAwarePaginator;

    public function getBuyerOrder(string $userId, string $orderId): array;

    public function expireUnpaidOrders(int $maximumAgeMinutes): int;

    public function cancelBuyerOrder(string $userId, string $orderId): array;
}
