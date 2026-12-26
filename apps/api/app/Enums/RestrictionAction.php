<?php

declare(strict_types=1);

namespace App\Enums;

enum RestrictionAction: string
{
    case Restrict = 'restrict';
    case Lift = 'lift';
}
