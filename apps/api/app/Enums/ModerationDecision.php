<?php

declare(strict_types=1);

namespace App\Enums;

enum ModerationDecision: string
{
    case Dismissed = 'dismissed';
    case Upheld = 'upheld';
}
