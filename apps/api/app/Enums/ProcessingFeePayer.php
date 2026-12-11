<?php

declare(strict_types=1);

namespace App\Enums;

enum ProcessingFeePayer: string
{
    case StoreConnectedAccount = 'merchant';
    case KobbiPlatform = 'platform';
}
