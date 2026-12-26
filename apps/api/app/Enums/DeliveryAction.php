<?php

declare(strict_types=1);

namespace App\Enums;

enum DeliveryAction: string
{
    case Dispatch = 'dispatch';
    case Deliver = 'deliver';
}
