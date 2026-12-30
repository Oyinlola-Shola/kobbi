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
        public string $storeConnectedAccountReference,
        public Money $amountToCharge,
        public Money $kobbiCommission,
        public string $buyerEmailAddress,
        public ?string $buyerName,
        public string $successUrl,
        public string $cancelUrl,
        public bool $platformEscrow = false,
    ) {
    }
}
