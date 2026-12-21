<?php

declare(strict_types=1);

namespace App\Services\Payments\Queries;

use App\Interfaces\PaymentTransactionRepositoryInterface;

final readonly class GetBuyerPaymentStatusQuery
{
    public function __construct(private PaymentTransactionRepositoryInterface $payments) {}

    public function getBuyerPaymentStatus(string $userId, string $paymentId): array
    {
        return $this->payments->getBuyerPaymentStatus($userId, $paymentId);
    }
}
