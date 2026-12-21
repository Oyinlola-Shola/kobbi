<?php

declare(strict_types=1);

namespace App\Enums;

enum LedgerEntryDirection: string
{
    case Debit = 'debit';
    case Credit = 'credit';
}
