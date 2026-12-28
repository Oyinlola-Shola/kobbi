<?php

declare(strict_types=1);

namespace App\Enums;

enum CheckoutSessionOutcome: string
{
    case Uncertain = 'uncertain';
    case ExpiredUnpaid = 'expired_unpaid';
    case CancelledUnpaid = 'cancelled_unpaid';
}
