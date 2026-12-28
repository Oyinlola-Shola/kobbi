<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use App\Types\Money;
use App\Enums\CheckoutSessionOutcome;

final readonly class VerifiedCheckoutSession
{
    public function __construct(
        public string $id,
        public ?string $reference,
        public CheckoutSessionOutcome $outcome,
        public Money $amount,
    ) {}
}
