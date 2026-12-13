<?php

declare(strict_types=1);

namespace App\Enums;

enum UserDisplayTheme: string
{
    case System = 'system';
    case Light = 'light';
    case Dark = 'dark';
}
