<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case Initializing = 'initializing';
    case Uncertain = 'uncertain';
    case Initialized = 'initialized';
    case Verified = 'verified';
    case Failed = 'failed';
    case Review = 'review';
}
