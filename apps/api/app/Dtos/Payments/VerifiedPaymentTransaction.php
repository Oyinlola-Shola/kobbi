<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use App\Types\Money;
use DateTimeImmutable;

final readonly class VerifiedPaymentTransaction
{
    public function __construct(
        public string $providerPaymentReference,
        public ?string $kobbiPaymentReference,
        public ?string $providerVirtualAccountReference,
        public Money $amountPaid,
        public bool $paymentSucceeded,
        public DateTimeImmutable $paidAt,
    ) {
    }
}
