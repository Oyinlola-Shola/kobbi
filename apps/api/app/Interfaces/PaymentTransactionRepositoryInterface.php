<?php

declare(strict_types=1);

namespace App\Interfaces;

interface PaymentTransactionRepositoryInterface
{
    public function getBuyerPaymentStatus(string $userId, string $paymentId): array;
}
