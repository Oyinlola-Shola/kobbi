<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use App\Enums\ProcessingFeePayer;
use App\Types\Money;
use DateTimeImmutable;

final readonly class VerifiedPaymentTransaction
{
    public function __construct(
        public string $providerPaymentReference,
        public ?string $providerCheckoutReference,
        public ?string $kobbiPaymentReference,
        public string $providerPaymentStatus,
        public bool $paymentSucceeded,
        public Money $amountCharged,
        public Money $amountPaid,
        public ?Money $kobbiCommission,
        public ?Money $providerProcessingFee,
        public ?ProcessingFeePayer $processingFeePaidBy,
        public ?DateTimeImmutable $completedAt,
        public ?string $subscriptionReference = null,
    ) {
    }

    public function isSettled(): bool
    {
        return $this->processingFeePaidBy !== null;
    }
}
