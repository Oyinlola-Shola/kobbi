<?php

declare(strict_types=1);

namespace App\Enums;

enum CommunicationRole: string
{
    case Buyer = 'buyer';
    case StoreMember = 'store_member';
    case Admin = 'admin';
    case Superadmin = 'superadmin';
}
