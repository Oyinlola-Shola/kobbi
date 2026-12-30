<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use App\Types\Money;

final readonly class PaymentRefundData
{
    public function __construct(
        public string $kobbiRefundReference,
        public ?string $storeConnectedAccountReference,
        public string $providerPaymentReference,
        public Money $amountToRefund,
        public string $refundReason,
    ) {
    }
}
