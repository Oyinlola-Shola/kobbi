<?php

declare(strict_types=1);

namespace App\Services\OrderReceipts\Commands;

use App\Interfaces\OrderReceiptRepositoryInterface;

final readonly class ConfirmOrderReceiptCommand
{
    public function __construct(private OrderReceiptRepositoryInterface $receipts) {}

    public function confirmOrderReceipt(string $userId, string $orderId): array
    {
        return $this->receipts->confirmOrderReceipt($userId, $orderId);
    }
}
