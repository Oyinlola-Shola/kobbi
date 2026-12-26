<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use App\Types\Money;

final readonly class VerifiedRefund
{
    public function __construct(public string $id, public string $charge, public string $reference, public string $status,
        public ?Money $requested, public ?Money $refunded, public ?Money $fee, public ?string $feeBearer) {}
}
