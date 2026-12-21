<?php

declare(strict_types=1);

use App\Constants\StoreRolePermissionDefaults;
use App\Enums\StorePermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_roles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 32);
            $table->boolean('is_system')->default(true);
            $table->timestamps();
            $table->unique(['store_id', 'name']);
        });

        Schema::create('store_permissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 64)->unique();
            $table->timestamps();
        });

        Schema::create('store_role_permissions', function (Blueprint $table): void {
            $table->foreignUuid('store_role_id')->constrained('store_roles')->cascadeOnDelete();
            $table->foreignUuid('store_permission_id')->constrained('store_permissions')->cascadeOnDelete();
            $table->primary(['store_role_id', 'store_permission_id']);
        });

        $permissionIds = [];
        foreach (StorePermission::cases() as $permission) {
            $permissionIds[$permission->value] = (string) Str::uuid();
            DB::table('store_permissions')->insert([
                'id' => $permissionIds[$permission->value],
                'code' => $permission->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (DB::table('stores')->pluck('id') as $storeId) {
            foreach (StoreRolePermissionDefaults::PERMISSIONS_BY_ROLE as $roleName => $permissions) {
                $roleId = (string) Str::uuid();
                DB::table('store_roles')->insert([
                    'id' => $roleId,
                    'store_id' => $storeId,
                    'name' => $roleName,
                    'is_system' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($permissions as $permission) {
                    DB::table('store_role_permissions')->insert([
                        'store_role_id' => $roleId,
                        'store_permission_id' => $permissionIds[$permission->value],
                    ]);
                }
            }
        }

        Schema::table('store_members', function (Blueprint $table): void {
            $table->foreign(['store_id', 'role'], 'store_members_store_role_foreign')
                ->references(['store_id', 'name'])->on('store_roles')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('store_members', function (Blueprint $table): void {
            $table->dropForeign('store_members_store_role_foreign');
        });
        Schema::dropIfExists('store_role_permissions');
        Schema::dropIfExists('store_permissions');
        Schema::dropIfExists('store_roles');
    }
};
