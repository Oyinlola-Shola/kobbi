<?php

declare(strict_types=1);

namespace App\Dtos\Payouts;

use App\Types\Money;

final readonly class VerifiedPayout
{
    public function __construct(
        public string $id,
        public ?string $reference,
        public ?string $destination,
        public string $status,
        public Money $amount,
        public ?Money $fee,
        public ?Money $totalDebited,
    ) {}
}
