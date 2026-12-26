<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\Store;
use App\Models\StoreInvitation;
use App\Models\StoreMember;
use App\Models\StoreRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface StoreManagementRepositoryInterface
{
    public function settings(User $user, string $storeId): Store;
    public function updateSettings(User $user, string $storeId, array $settings): Store;
    public function roles(User $user, string $storeId): Collection;
    public function saveRole(User $user, string $storeId, ?string $roleId, string $name, array $permissions): StoreRole;
    public function deleteRole(User $user, string $storeId, string $roleId): void;
    public function members(User $user, string $storeId): Collection;
    public function invite(User $user, string $storeId, string $roleId, string $email): array;
    public function accept(User $user, string $token, ?string $storeId = null): StoreMember;
    public function changeMember(User $user, string $storeId, string $memberId, ?string $roleId): StoreMember;
}
