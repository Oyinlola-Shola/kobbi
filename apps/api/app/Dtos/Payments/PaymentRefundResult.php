<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

final readonly class PaymentRefundResult
{
    public function __construct(
        public string $providerRefundReference,
        public bool $refundAcceptedByProvider,
    ) {
    }
}
