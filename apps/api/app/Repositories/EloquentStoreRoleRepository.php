<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\StoreRoleProtectedException;
use App\Interfaces\StoreRoleRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentStoreRoleRepository implements StoreRoleRepositoryInterface
{
    public function getStoreRoles(string $storeId): array
    {
        $rows = DB::table('store_roles')->leftJoin('store_role_permissions',
            'store_role_permissions.store_role_id', '=', 'store_roles.id')
            ->leftJoin('store_permissions', 'store_permissions.id', '=', 'store_role_permissions.store_permission_id')
            ->where('store_roles.store_id', $storeId)
            ->orderBy('store_roles.name')->orderBy('store_permissions.code')
            ->get(['store_roles.id', 'store_roles.name', 'store_roles.is_system', 'store_permissions.code']);
        $roles = [];
        foreach ($rows as $row) {
            $roles[$row->id] ??= ['name' => $row->name, 'isSystem' => (bool) $row->is_system, 'permissions' => []];
            if ($row->code !== null) {
                $roles[$row->id]['permissions'][] = $row->code;
            }
        }

        return array_values($roles);
    }

    public function createCustomStoreRole(string $storeId, string $name, array $permissions): array
    {
        return DB::transaction(function () use ($storeId, $name, $permissions): array {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $id = (string) Str::uuid();
            DB::table('store_roles')->insert([
                'id' => $id, 'store_id' => $storeId, 'name' => $name, 'is_system' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->replacePermissions($id, $permissions);

            return $this->getStoreRole($storeId, $name);
        });
    }

    public function updateCustomStoreRole(string $storeId, string $roleName, string $name, array $permissions): array
    {
        return DB::transaction(function () use ($storeId, $roleName, $name, $permissions): array {
            $role = $this->lockCustomRole($storeId, $roleName);
            DB::table('store_roles')->where('id', $role->id)->update(['name' => $name, 'updated_at' => now()]);
            $this->replacePermissions($role->id, $permissions);

            return $this->getStoreRole($storeId, $name);
        });
    }

    public function deleteCustomStoreRole(string $storeId, string $roleName): void
    {
        DB::transaction(function () use ($storeId, $roleName): void {
            $role = $this->lockCustomRole($storeId, $roleName);
            if (DB::table('store_members')->where('store_id', $storeId)->where('role', $roleName)->exists()) {
                throw new StoreRoleProtectedException;
            }
            if (DB::table('store_member_invitations')->where('store_id', $storeId)->where('role', $roleName)->exists()) {
                throw new StoreRoleProtectedException;
            }
            DB::table('store_roles')->where('id', $role->id)->delete();
        });
    }

    private function lockCustomRole(string $storeId, string $name): object
    {
        $role = DB::table('store_roles')->where('store_id', $storeId)->where('name', $name)
            ->lockForUpdate()->first();
        abort_if($role === null, 404);
        if ($role->is_system) {
            throw new StoreRoleProtectedException;
        }

        return $role;
    }

    private function getStoreRole(string $storeId, string $name): array
    {
        return collect($this->getStoreRoles($storeId))->firstWhere('name', $name) ?? abort(404);
    }

    private function replacePermissions(string $roleId, array $permissions): void
    {
        DB::table('store_role_permissions')->where('store_role_id', $roleId)->delete();
        $permissionIds = DB::table('store_permissions')->whereIn('code', $permissions)->pluck('id', 'code');
        foreach ($permissions as $permission) {
            DB::table('store_role_permissions')->insert([
                'store_role_id' => $roleId, 'store_permission_id' => $permissionIds[$permission],
            ]);
        }
    }
}
