<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use DateTimeImmutable;

final readonly class PaymentInitializationResult
{
    public function __construct(
        public string $providerCheckoutReference,
        public string $paymentRedirectUrl,
        public ?DateTimeImmutable $expiresAt,
    ) {
    }
}
