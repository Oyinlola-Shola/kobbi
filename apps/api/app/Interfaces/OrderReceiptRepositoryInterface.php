<?php

declare(strict_types=1);

namespace App\Interfaces;

interface OrderReceiptRepositoryInterface
{
    public function automaticallyConfirmOrderReceipts(int $daysAfterDelivery): int;

    public function confirmOrderReceipt(string $userId, string $orderId): array;

    public function getOrderReceipt(string $userId, string $orderId): array;
}
