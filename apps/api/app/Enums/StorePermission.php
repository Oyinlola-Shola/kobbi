<?php

declare(strict_types=1);

namespace App\Enums;

enum StorePermission: string
{
    case ProductsView = 'products.view';
    case ProductsManage = 'products.manage';
    case InventoryManage = 'inventory.manage';
    case OrdersView = 'orders.view';
    case OrdersManage = 'orders.manage';
    case DeliveriesManage = 'deliveries.manage';
    case FinanceView = 'finance.view';
    case FinanceManage = 'finance.manage';
    case FinanceWithdraw = 'finance.withdraw';
    case AdvertisingManage = 'advertising.manage';
    case MembersManage = 'members.manage';
    case SettingsManage = 'settings.manage';
}
