<?php

declare(strict_types=1);

namespace App\Enums;

enum PlatformEscrowCoverage: string
{
    case Covered = 'covered';
    case Settling = 'settling';
    case Shortfall = 'shortfall';
    case Unavailable = 'unavailable';
}
