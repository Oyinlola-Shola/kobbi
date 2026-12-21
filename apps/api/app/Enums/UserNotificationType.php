<?php

declare(strict_types=1);

namespace App\Enums;

enum UserNotificationType: string
{
    case OrderRefunded = 'order_refunded';
    case OrderPaid = 'order_paid';
    case DisputeDismissed = 'dispute_dismissed';
    case DisputeOpened = 'dispute_opened';
}
