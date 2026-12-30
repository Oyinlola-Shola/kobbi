<?php

declare(strict_types=1);

namespace App\Enums;

enum StoreSubscriptionStatus: string
{
    case Initializing = 'initializing';
    case Pending = 'pending';
    case Active = 'active';
    case PastDue = 'past_due';
    case Unpaid = 'unpaid';
    case Canceled = 'canceled';
    case Paused = 'paused';
}
