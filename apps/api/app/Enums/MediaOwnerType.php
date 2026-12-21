<?php

declare(strict_types=1);

namespace App\Enums;

enum MediaOwnerType: string
{
    case User = 'user';
    case Store = 'store';
}
