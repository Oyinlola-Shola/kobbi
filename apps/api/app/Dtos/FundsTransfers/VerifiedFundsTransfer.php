<?php

declare(strict_types=1);

namespace App\Dtos\FundsTransfers;

use App\Types\Money;

final readonly class VerifiedFundsTransfer
{
    public function __construct(public string $id, public string $source, public string $destination,
        public string $reference, public string $status, public Money $amount) {}
}
