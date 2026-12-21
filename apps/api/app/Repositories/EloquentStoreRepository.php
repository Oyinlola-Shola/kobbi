<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\StoreAppearanceDefaults;
use App\Constants\StoreReservedSlugs;
use App\Constants\StoreRolePermissionDefaults;
use App\Constants\StoreSlugLimits;
use App\Enums\StoreColorTheme;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StorePublicationStatus;
use App\Enums\StoreThemeTemplate;
use App\Interfaces\StoreRepositoryInterface;
use App\Models\Store;
use App\Models\User;
use App\Services\Stores\Dtos\CreateStoreData;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentStoreRepository implements StoreRepositoryInterface
{
    public function getMarketplaceStore(string $slug): Store
    {
        return Store::query()->where('slug', $slug)->where('publication_status', StorePublicationStatus::Published)->firstOrFail();
    }

    public function getMarketplaceStores(): LengthAwarePaginator
    {
        return Store::query()->where('publication_status', StorePublicationStatus::Published)
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(25);
    }

    public function createStoreApplication(User $owner, CreateStoreData $createStoreData): Store
    {
        return DB::transaction(function () use ($owner, $createStoreData): Store {
            $store = Store::query()->create([
                'owner_user_id' => $owner->id,
                'name' => $createStoreData->name,
                'slug' => $this->createUniqueStoreSlug($createStoreData->name),
                'publication_status' => StorePublicationStatus::Draft,
                'theme_template' => StoreAppearanceDefaults::THEME_TEMPLATE,
                'color_theme' => StoreAppearanceDefaults::COLOR_THEME,
            ]);

            $this->createSystemRoles($store->id);
            $store->memberships()->create([
                'user_id' => $owner->id,
                'role' => StoreMemberRole::Owner,
                'status' => StoreMemberStatus::Active,
            ]);

            return $store;
        });
    }

    public function getStoreAppearance(string $storeId): array
    {
        $store = Store::query()->whereKey($storeId)->firstOrFail();

        return ['themeTemplate' => $store->theme_template->value, 'colorTheme' => $store->color_theme->value];
    }

    public function updateStoreAppearance(string $storeId, StoreThemeTemplate $template, StoreColorTheme $color): array
    {
        return DB::transaction(function () use ($storeId, $template, $color): array {
            $store = Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();
            $store->theme_template = $template;
            $store->color_theme = $color;
            $store->save();

            return ['themeTemplate' => $template->value, 'colorTheme' => $color->value];
        });
    }

    public function listActiveOwnerStores(User $owner): Collection
    {
        return Store::query()
            ->whereHas('memberships', static function ($query) use ($owner): void {
                $query->where('user_id', $owner->id)
                    ->where('role', StoreMemberRole::Owner)
                    ->where('status', StoreMemberStatus::Active);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function getStoreSettings(string $storeId): ?Store
    {
        return Store::query()->whereKey($storeId)->first();
    }

    public function updateStoreSettings(string $storeId, array $settings): Store
    {
        return DB::transaction(function () use ($storeId, $settings): Store {
            $store = Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();
            $store->name = $settings['name'];
            if (array_key_exists('description', $settings)) {
                $store->description = $settings['description'];
            }
            if (array_key_exists('supportEmail', $settings)) {
                $store->support_email = $settings['supportEmail'];
            }
            if (array_key_exists('timezone', $settings)) {
                $store->timezone = $settings['timezone'];
            }
            $store->save();

            return $store;
        });
    }

    private function createSystemRoles(string $storeId): void
    {
        $permissions = DB::table('store_permissions')->pluck('id', 'code');

        foreach (StoreRolePermissionDefaults::PERMISSIONS_BY_ROLE as $roleName => $rolePermissions) {
            $roleId = (string) Str::uuid();
            DB::table('store_roles')->insert([
                'id' => $roleId,
                'store_id' => $storeId,
                'name' => $roleName,
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($rolePermissions as $permission) {
                DB::table('store_role_permissions')->insert([
                    'store_role_id' => $roleId,
                    'store_permission_id' => $permissions[$permission->value],
                ]);
            }
        }
    }

    private function createUniqueStoreSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: StoreSlugLimits::FALLBACK, StoreSlugLimits::MAXIMUM_LENGTH, '');
        if (in_array($base, StoreReservedSlugs::VALUES, true)) {
            $base = 'store-'.$base;
        }
        $slug = $base;
        $suffix = 2;
        while (Store::query()->where('slug', $slug)->exists()) {
            $tail = '-'.$suffix++;
            $slug = Str::limit($base, StoreSlugLimits::MAXIMUM_LENGTH - strlen($tail), '').$tail;
        }

        return $slug;
    }
}
