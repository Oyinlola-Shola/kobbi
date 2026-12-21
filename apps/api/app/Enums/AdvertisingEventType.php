<?php

declare(strict_types=1);

namespace App\Enums;

enum AdvertisingEventType: string
{
    case Impression = 'impression';
    case Click = 'click';
}
