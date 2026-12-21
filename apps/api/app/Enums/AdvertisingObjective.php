<?php

declare(strict_types=1);

namespace App\Enums;

enum AdvertisingObjective: string
{
    case Awareness = 'awareness';
    case Traffic = 'traffic';
    case Conversions = 'conversions';
}
