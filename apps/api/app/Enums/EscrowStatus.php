<?php

declare(strict_types=1);

namespace App\Enums;

enum EscrowStatus: string
{
    case Held = 'held';
    case Released = 'released';
    case Disputed = 'disputed';
    case Refunded = 'refunded';
}
