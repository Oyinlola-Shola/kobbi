<?php

declare(strict_types=1);

namespace App\Dtos\Payouts;

final readonly class PayoutDestination
{
    public function __construct(public string $id, public string $currency, public bool $usable) {}
}
