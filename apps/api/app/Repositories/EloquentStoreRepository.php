<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StorePublicationStatus;
use App\Interfaces\StoreRepositoryInterface;
use App\Models\Store;
use App\Models\User;
use App\Services\Stores\Dtos\CreateStoreData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentStoreRepository implements StoreRepositoryInterface
{
    public function createStoreApplication(User $owner, CreateStoreData $createStoreData): Store
    {
        return DB::transaction(function () use ($owner, $createStoreData): Store {
            $store = Store::query()->create([
                'owner_user_id' => $owner->id,
                'name' => $createStoreData->name,
                'slug' => $this->uniqueStoreSlug($createStoreData->name),
                'publication_status' => StorePublicationStatus::Draft,
            ]);

            $store->memberships()->create([
                'user_id' => $owner->id,
                'role' => StoreMemberRole::Owner,
                'status' => StoreMemberStatus::Active,
            ]);

            return $store;
        });
    }

    public function listActiveOwnerStores(User $owner): Collection
    {
        return Store::query()
            ->with('coverMediaFile')
            ->whereHas('memberships', static function ($query) use ($owner): void {
                $query->where('user_id', $owner->id)
                    ->where('role', StoreMemberRole::Owner)
                    ->where('status', StoreMemberStatus::Active);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    private function uniqueStoreSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'store', 170, '');
        $slug = $base;
        for ($suffix = 2; Store::query()->where('slug', $slug)->exists(); $suffix++) {
            $slug = Str::limit($base, 170 - strlen((string) $suffix), '').'-'.$suffix;
        }
        return $slug;
    }
}
