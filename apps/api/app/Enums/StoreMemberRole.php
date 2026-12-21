<?php

declare(strict_types=1);

namespace App\Enums;

enum StoreMemberRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case InventoryManager = 'inventory_manager';
    case OrderManager = 'order_manager';
    case FinanceManager = 'finance_manager';

    public static function assignableValues(): array
    {
        return array_values(array_map(
            static fn (self $role): string => $role->value,
            array_filter(self::cases(), static fn (self $role): bool => $role !== self::Owner),
        ));
    }
}
