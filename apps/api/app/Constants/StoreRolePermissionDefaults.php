<?php

declare(strict_types=1);

namespace App\Constants;

use App\Enums\StoreMemberRole;
use App\Enums\StorePermission;

final class StoreRolePermissionDefaults
{
    public const array PERMISSIONS_BY_ROLE = [
        StoreMemberRole::Owner->value => [
            StorePermission::ProductsView, StorePermission::ProductsManage, StorePermission::InventoryManage,
            StorePermission::OrdersView, StorePermission::OrdersManage, StorePermission::DeliveriesManage,
            StorePermission::FinanceView, StorePermission::FinanceManage, StorePermission::FinanceWithdraw,
            StorePermission::AdvertisingManage, StorePermission::MembersManage, StorePermission::SettingsManage,
        ],
        StoreMemberRole::Manager->value => [
            StorePermission::ProductsView, StorePermission::ProductsManage, StorePermission::InventoryManage,
            StorePermission::OrdersView, StorePermission::OrdersManage, StorePermission::DeliveriesManage,
            StorePermission::FinanceView, StorePermission::AdvertisingManage, StorePermission::MembersManage,
            StorePermission::SettingsManage,
        ],
        StoreMemberRole::InventoryManager->value => [
            StorePermission::ProductsView, StorePermission::InventoryManage,
        ],
        StoreMemberRole::OrderManager->value => [
            StorePermission::OrdersView, StorePermission::OrdersManage, StorePermission::DeliveriesManage,
        ],
        StoreMemberRole::FinanceManager->value => [
            StorePermission::FinanceView, StorePermission::FinanceWithdraw,
        ],
    ];
}
