<?php

declare(strict_types=1);

namespace App\Dtos\Payouts;

use App\Types\Money;

final readonly class ConnectedAccountPayoutData
{
    public function __construct(
        public string $kobbiPayoutReference,
        public string $providerConnectedAccountReference,
        public string $providerPayoutDestinationReference,
        public Money $amountToPayOut,
        public string $payoutNarration,
    ) {
    }
}
