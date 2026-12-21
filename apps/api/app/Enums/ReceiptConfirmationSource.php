<?php

declare(strict_types=1);

namespace App\Enums;

enum ReceiptConfirmationSource: string
{
    case Buyer = 'buyer';
    case Automatic = 'automatic';
}
