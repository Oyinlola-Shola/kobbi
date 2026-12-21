<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payments\PaymentInitializationResult;

interface PaymentInitializationRepositoryInterface
{
    public function getPayableOrder(string $userId, string $orderId): object;

    public function claimPayment(string $userId, string $orderId, int $commissionBasisPoints): object;

    public function getPaymentCheckout(string $userId, string $paymentId): array;

    public function recordCheckout(string $paymentId, PaymentInitializationResult $result): void;
}
