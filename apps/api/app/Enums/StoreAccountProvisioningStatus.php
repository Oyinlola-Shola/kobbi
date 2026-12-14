<?php

declare(strict_types=1);

namespace App\Enums;

enum StoreAccountProvisioningStatus: string
{
    case Provisioning = 'provisioning';
    case Provisioned = 'provisioned';
}
