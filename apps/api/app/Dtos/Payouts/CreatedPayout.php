<?php

declare(strict_types=1);

namespace App\Dtos\Payouts;

final readonly class CreatedPayout
{
    public function __construct(
        public string $providerPayoutReference,
        public string $providerPayoutStatus,
        public \App\Types\Money $fee,
    ) {
    }
}
