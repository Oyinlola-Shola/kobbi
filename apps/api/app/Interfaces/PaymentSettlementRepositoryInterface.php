<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\MarketplaceOrder;
use App\Models\MarketplacePayment;
use Closure;

interface PaymentSettlementRepositoryInterface
{
    public function transaction(Closure $operation): mixed;

    public function lockOrder(string $orderId): MarketplaceOrder;

    public function lockPayment(string $paymentId): MarketplacePayment;

    public function lockEvent(string $eventId): ?object;

    public function recordEscrow(string $orderId, string $paymentId, string $transactionId, int $lockedMinor, string $currency, bool $feeSettled): void;

    public function markVerified(MarketplacePayment $payment, string $chargeId): void;

    public function hasProviderDispute(string $paymentId): bool;

    public function markFailed(MarketplacePayment $payment): void;

    public function markReview(MarketplacePayment $payment): void;
}
