<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\ProviderWebhookEvent;
use App\Dtos\Payments\VerifiedProviderDispute;
use App\Models\MarketplacePayment;
use App\Models\User;

interface MarketplacePaymentRepositoryInterface
{
    public function claim(User $buyer, string $orderId, string $key): MarketplacePayment;

    public function saveInitialization(MarketplacePayment $payment, PaymentInitializationResult $result): MarketplacePayment;

    public function markUncertain(MarketplacePayment $payment): void;

    public function existsForOrder(string $orderId): bool;

    public function owned(User $buyer, string $paymentId): MarketplacePayment;

    public function receive(ProviderWebhookEvent $event): void;

    public function pendingEvents(int $limit): array;

    public function recordVerifiedDispute(string $eventId, VerifiedProviderDispute $dispute): void;

    public function completeEvent(string $eventId, string $status): void;

    public function retryEvent(string $eventId): void;

    public function matchPlatformPayment(string $checkoutReference): ?MarketplacePayment;

    public function matchPayment(string $account, string $checkoutReference): ?MarketplacePayment;

}
