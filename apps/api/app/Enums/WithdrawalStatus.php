<?php

declare(strict_types=1);

namespace App\Enums;

enum WithdrawalStatus: string
{
    case Requested = 'requested';
    case Submitting = 'submitting';
    case Processing = 'processing';
    case Uncertain = 'uncertain';
    case Completed = 'completed';
    case Reversed = 'reversed';
    case Review = 'review';
}
