<?php

declare(strict_types=1);

namespace App\Types;

use App\Enums\LedgerEntrySide;
use InvalidArgumentException;

final readonly class LedgerPostingLine
{
    public function __construct(public string $accountId, public LedgerEntrySide $side, public Money $amount)
    {
        if ($amount->amountInMinorUnits <= 0) {
            throw new InvalidArgumentException('Ledger amounts must be positive.');
        }
    }
}
