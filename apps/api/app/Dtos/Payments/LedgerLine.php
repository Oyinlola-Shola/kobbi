<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Types\Money;

final readonly class LedgerLine
{
    public function __construct(
        public LedgerAccountType $account,
        public LedgerEntryDirection $direction,
        public Money $amount,
    ) {
    }
}
