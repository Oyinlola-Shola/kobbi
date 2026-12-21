<?php

declare(strict_types=1);

namespace App\Enums;

enum StoreMemberRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
}
