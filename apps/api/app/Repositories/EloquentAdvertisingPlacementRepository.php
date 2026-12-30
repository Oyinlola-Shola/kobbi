<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\AdvertisingCampaignStatus;
use App\Enums\StorePermission;
use App\Interfaces\AdvertisingPlacementRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\AdvertisingCampaign;
use App\Models\Store;
use App\Models\User;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class EloquentAdvertisingPlacementRepository implements AdvertisingPlacementRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access) {}

    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function authorizeFunding(User $actor, string $storeId): void
    {
        $this->access->verifyStoreMemberHasPermission($actor, $storeId, StorePermission::AdvertisingManage, true);
        $this->access->verifyStoreMemberHasPermission($actor, $storeId, StorePermission::FinanceManage);
    }

    public function lockCampaign(string $id, ?string $storeId = null): AdvertisingCampaign
    {
        $campaign = AdvertisingCampaign::query()->whereKey($id)->when($storeId !== null,
            fn ($query) => $query->where('store_id', $storeId))->firstOrFail();
        Store::query()->whereKey($campaign->store_id)->lockForUpdate()->firstOrFail();

        return AdvertisingCampaign::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function hasExternalFunding(string $campaign): bool
    {
        return DB::table('advertising_checkout_payments')->where('campaign_id', $campaign)->where('status', 'paid')->exists();
    }

    public function reservedCheckoutAmount(string $campaign): int
    {
        return (int) DB::table('advertising_checkout_payments')->where('campaign_id', $campaign)
            ->whereIn('status', ['initializing', 'pending'])->sum('amount_minor');
    }

    public function funding(string $key): ?object
    {
        return DB::table('advertising_funding')->where('idempotency_key', $key)->first();
    }

    public function recordFunding(AdvertisingCampaign $campaign, string $key, int $amount, string $transactionId): void
    {
        DB::table('advertising_funding')->insert(['id' => (string) Str::uuid(), 'campaign_id' => $campaign->id,
            'idempotency_key' => $key, 'amount_minor' => $amount, 'ledger_transaction_id' => $transactionId, 'created_at' => now()]);
        $campaign->fill(['funded_minor' => $campaign->funded_minor + $amount])->save();
    }

    public function returnUnusedFunding(AdvertisingCampaign $campaign): void
    {
        $campaign->fill(['funded_minor' => $campaign->spent_minor])->save();
    }

    public function placements(int $limit): Collection
    {
        return AdvertisingCampaign::query()->where('status', AdvertisingCampaignStatus::Approved)
            ->whereColumn('funded_minor', '>', 'spent_minor')->orderBy('created_at')->limit($limit)->get()
            ->filter(fn ($campaign) => $this->eligible($campaign))->values();
    }

    public function eligible(AdvertisingCampaign $campaign): bool
    {
        return $campaign->status === AdvertisingCampaignStatus::Approved
            && PublicCatalogueProducts::eligible()->where('store_id', $campaign->store_id)->whereKey($campaign->product_id)->exists();
    }

    public function event(string $servingId, string $type): ?object
    {
        return DB::table('advertising_events')->where('serving_id', $servingId)->where('type', $type)->first();
    }

    public function recordEvent(AdvertisingCampaign $campaign, string $servingId, string $type, int $amount, string $transactionId): void
    {
        DB::table('advertising_events')->insert(['id' => (string) Str::uuid(), 'campaign_id' => $campaign->id,
            'serving_id' => $servingId, 'type' => $type, 'amount_minor' => $amount,
            'ledger_transaction_id' => $transactionId, 'created_at' => now()]);
        $campaign->fill(['spent_minor' => $campaign->spent_minor + $amount])->save();
    }
}
