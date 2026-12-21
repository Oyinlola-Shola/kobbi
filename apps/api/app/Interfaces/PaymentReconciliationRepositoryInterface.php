<?php

declare(strict_types=1);

namespace App\Interfaces;

interface PaymentReconciliationRepositoryInterface
{
    public function getPendingPaymentEvents(): array;

    public function findPaymentForEvent(string $accountReference, string $checkoutReference, string $paymentReference): ?object;

    public function deferPaymentEvent(string $eventId): void;

    public function markPaymentEventProcessed(string $eventId): void;
}
