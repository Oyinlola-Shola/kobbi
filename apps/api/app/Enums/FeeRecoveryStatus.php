<?php

declare(strict_types=1);

namespace App\Enums;

enum FeeRecoveryStatus: string
{
    case Ready = 'ready';
    case Submitting = 'submitting';
    case Uncertain = 'uncertain';
    case Completed = 'completed';
    case Review = 'review';
}
