<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

final readonly class PaymentInitializationResult
{
    public function __construct(
        public string $providerPaymentReference,
        public ?string $paymentRedirectUrl,
        public array $paymentInstructions,
    ) {
    }
}
