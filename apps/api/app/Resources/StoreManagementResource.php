<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\Store;
use App\Models\StoreMember;
use App\Models\StoreRole;

final class StoreManagementResource
{
    public static function settings(Store $store): array
    {
        return ['id' => $store->id, 'name' => $store->name, 'slug' => $store->slug,
            'description' => $store->description, 'supportEmail' => $store->support_email, 'timezone' => $store->timezone];
    }

    public static function role(StoreRole $role): array
    {
        return ['id' => $role->id, 'name' => $role->name, 'permissions' => $role->permissions];
    }

    public static function member(StoreMember $member): array
    {
        return ['id' => $member->id, 'userId' => $member->user_id, 'roleId' => $member->store_role_id,
            'role' => $member->role->value, 'status' => $member->status->value];
    }
}
