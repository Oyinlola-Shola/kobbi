<?php

declare(strict_types=1);

namespace App\Enums;

enum WithdrawalStatus: string
{
    case Requested = 'requested';
    case ReviewRequired = 'review_required';
    case Processing = 'processing';
    case Completed = 'completed';
    case Reversed = 'reversed';
    case Rejected = 'rejected';
}
