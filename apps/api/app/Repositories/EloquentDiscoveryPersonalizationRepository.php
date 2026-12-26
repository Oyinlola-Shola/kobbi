<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\DiscoveryFeedLimits;
use App\Enums\StorePublicationStatus;
use App\Interfaces\DiscoveryPersonalizationRepositoryInterface;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentDiscoveryPersonalizationRepository implements DiscoveryPersonalizationRepositoryInterface
{
    public function updateSearchOptIn(string $userId, bool $optIn): void
    {
        DB::transaction(function () use ($userId, $optIn): void {
            $this->lockPreferences($userId);
            DB::table('discovery_preferences')->where('user_id', $userId)->update(['search_opt_in' => $optIn, 'updated_at' => now()]);
            if (! $optIn) {
                DB::table('discovery_search_activities')->where('user_id', $userId)->delete();
            }
        });
    }

    public function setStoreFollow(string $userId, string $storeSlug, bool $following): void
    {
        $store = PublicStoreVisibility::apply(Store::query())->where('slug', $storeSlug)->where('publication_status', StorePublicationStatus::Published->value)->firstOrFail();
        $follow = DB::table('discovery_store_follows')->where('user_id', $userId)->where('store_id', $store->id);
        if ($following) {
            DB::table('discovery_store_follows')->insertOrIgnore([
                'user_id' => $userId, 'store_id' => $store->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } else {
            $follow->delete();
        }
    }

    public function recordSearch(string $userId, string $term): void
    {
        DB::transaction(function () use ($userId, $term): void {
            $preferences = $this->lockPreferences($userId);
            if (! $preferences->search_opt_in) {
                return;
            }
            DB::table('discovery_search_activities')->insert([
                'id' => (string) Str::uuid(), 'user_id' => $userId, 'term' => mb_strtolower(trim($term)),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $activities = DB::table('discovery_search_activities')->where('user_id', $userId);
            (clone $activities)->where('created_at', '<', now()->subDays(DiscoveryFeedLimits::SEARCH_RETENTION_DAYS))->delete();
            $retained = (clone $activities)->orderByDesc('created_at')->orderByDesc('id')
                ->limit(DiscoveryFeedLimits::MAXIMUM_SEARCH_ACTIVITIES)->pluck('id');
            $activities->whereNotIn('id', $retained)->delete();
        });
    }

    private function lockPreferences(string $userId): object
    {
        DB::table('discovery_preferences')->insertOrIgnore([
            'user_id' => $userId, 'search_opt_in' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('discovery_preferences')->where('user_id', $userId)->lockForUpdate()->first();
    }
}
