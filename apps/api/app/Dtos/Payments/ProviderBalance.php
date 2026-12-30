<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use App\Types\Money;

final readonly class ProviderBalance
{
    public function __construct(public Money $available, public Money $pending, public Money $reserve) {}
}
