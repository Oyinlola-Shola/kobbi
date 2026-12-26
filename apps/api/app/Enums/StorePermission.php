<?php

declare(strict_types=1);

namespace App\Enums;

enum StorePermission: string
{
    case SettingsManage = 'settings.manage';
    case MembersManage = 'members.manage';
    case RolesManage = 'roles.manage';
    case ProductsManage = 'products.manage';
    case CollectionsManage = 'collections.manage';
    case ShippingManage = 'shipping.manage';
    case OrdersView = 'orders.view';
    case OrdersFulfil = 'orders.fulfil';
    case InventoryManage = 'inventory.manage';
    case MessagesManage = 'messages.manage';
    case AdvertisingManage = 'advertising.manage';
    case FinanceView = 'finance.view';
    case FinanceManage = 'finance.manage';
    case FinanceWithdraw = 'finance.withdraw';
}
