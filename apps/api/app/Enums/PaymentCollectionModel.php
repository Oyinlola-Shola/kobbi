<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentCollectionModel: string
{
    case DirectCharge = 'direct_charge';
    case PlatformEscrow = 'platform_escrow';
}
