<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderRefundStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Paid = 'paid';
    case ReviewRequired = 'review_required';
}
