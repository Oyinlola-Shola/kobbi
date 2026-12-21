<?php

declare(strict_types=1);

namespace App\Services\OrderReceipts\Queries;

use App\Interfaces\OrderReceiptRepositoryInterface;

final readonly class GetOrderReceiptQuery
{
    public function __construct(private OrderReceiptRepositoryInterface $receipts) {}

    public function getOrderReceipt(string $userId, string $orderId): array
    {
        return $this->receipts->getOrderReceipt($userId, $orderId);
    }
}
