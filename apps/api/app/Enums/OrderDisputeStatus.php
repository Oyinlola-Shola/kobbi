<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderDisputeStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
}
