<?php

declare(strict_types=1);

namespace App\Enums;

enum StockMovementType: string
{
    case Initial = 'initial';
    case Adjustment = 'adjustment';
    case Consumed = 'consumed';
}
