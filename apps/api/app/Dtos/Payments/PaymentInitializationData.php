<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use App\Types\Money;

final readonly class PaymentInitializationData
{
    public function __construct(
        public string $kobbiPaymentReference,
        public string $orderId,
        public string $storeId,
        public Money $amountToCharge,
        public string $buyerEmailAddress,
        public string $callbackUrl,
    ) {
    }
}
