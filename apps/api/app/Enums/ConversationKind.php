<?php

declare(strict_types=1);

namespace App\Enums;

enum ConversationKind: string
{
    case StoreCustomer = 'store_customer';
    case PlatformSupport = 'platform_support';
}
