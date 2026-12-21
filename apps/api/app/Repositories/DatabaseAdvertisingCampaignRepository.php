<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Configs\AdvertisingConfiguration;
use App\Dtos\Payments\LedgerLine;
use App\Enums\AdvertisingObjective;
use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Enums\AdvertisingCampaignStatus;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionType;
use App\Errors\WithdrawalUnavailableException;
use App\Interfaces\LedgerRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\Money;
use App\Errors\AdvertisingCampaignNotEditableException;
use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseAdvertisingCampaignRepository implements AdvertisingCampaignRepositoryInterface
{
    public function __construct(private LedgerRepositoryInterface $ledger, private PostLedgerTransactionCommand $postings, private AdvertisingConfiguration $configuration) {}

    public function getSponsoredAdvertisingCampaigns(string $placement, ?string $search, ?string $productId): array
    {
        return DB::table('advertising_campaigns as campaigns')->join('stores', 'stores.id', '=', 'campaigns.store_id')
            ->join('advertising_campaign_placements as placements', 'placements.campaign_id', '=', 'campaigns.id')
            ->leftJoin('products', function ($join): void {
                $join->on('products.id', '=', 'campaigns.product_id')->on('products.store_id', '=', 'campaigns.store_id');
            })
            ->where('campaigns.status', AdvertisingCampaignStatus::Active->value)
            ->where('stores.publication_status', StorePublicationStatus::Published->value)
            ->where('placements.placement', $placement)->where('campaigns.starts_at', '<=', now())->where('campaigns.ends_at', '>', now())
            ->whereNotNull('campaigns.unit_cost_minor')->whereRaw('campaigns.budget_minor - campaigns.spent_minor >= campaigns.unit_cost_minor')
            ->where(fn ($query) => $query->whereNull('campaigns.product_id')->orWhere('products.status', ProductStatus::Published->value))
            ->when($productId !== null, fn ($query) => $query->where('campaigns.product_id', $productId))
            ->when($search !== null, function ($query) use ($search): void {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
                $query->where(fn ($query) => $query->whereRaw("LOWER(products.name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(stores.name) LIKE LOWER(?) ESCAPE '!'", [$pattern]));
            })->inRandomOrder()->limit(10)->get(['campaigns.id', 'campaigns.product_id', 'products.slug as product_slug',
                'products.name as product_name', 'stores.slug as store_slug', 'stores.name as store_name'])->all();
    }

    public function advanceAdvertisingCampaigns(): int
    {
        $count = 0;
        $ids = DB::table('advertising_campaigns')->whereIn('status', [
            AdvertisingCampaignStatus::Approved->value, AdvertisingCampaignStatus::Active->value,
            AdvertisingCampaignStatus::Exhausted->value,
        ])->whereNull('budget_returned_at')->orderBy('id')->pluck('id');
        foreach ($ids as $id) {
            $count += (int) DB::transaction(function () use ($id): bool {
                $reference = DB::table('advertising_campaigns')->where('id', $id)->firstOrFail();
                DB::table('stores')->where('id', $reference->store_id)->lockForUpdate()->firstOrFail();
                $campaign = DB::table('advertising_campaigns')->where('id', $id)->lockForUpdate()->firstOrFail();
                if ($campaign->budget_returned_at !== null) {
                    return false;
                }
                if ($campaign->status === AdvertisingCampaignStatus::Approved->value
                    && now()->gte($campaign->starts_at) && now()->lt($campaign->ends_at)) {
                    DB::table('advertising_campaigns')->where('id', $id)->update([
                        'status' => AdvertisingCampaignStatus::Active->value, 'updated_at' => now(),
                    ]);

                    return true;
                }
                if (now()->lt($campaign->ends_at) && $campaign->status !== AdvertisingCampaignStatus::Exhausted->value) {
                    return false;
                }
                $remaining = (int) $campaign->budget_minor - (int) $campaign->spent_minor;
                if ($remaining > 0) {
                    $amount = Money::fromMinorUnits($remaining, $campaign->currency);
                    $this->postings->postLedgerTransaction($campaign->store_id, 'campaign-return-'.$id, 'campaign-return-'.$id,
                        LedgerTransactionType::CampaignBudgetReturned, [
                            new LedgerLine(LedgerAccountType::AdvertisingPrepaid, LedgerEntryDirection::Debit, $amount),
                            new LedgerLine(LedgerAccountType::StoreWithdrawable, LedgerEntryDirection::Credit, $amount),
                        ]);
                }
                $status = $campaign->status === AdvertisingCampaignStatus::Exhausted->value
                    ? AdvertisingCampaignStatus::Exhausted : AdvertisingCampaignStatus::Expired;
                DB::table('advertising_campaigns')->where('id', $id)->update([
                    'status' => $status->value, 'budget_returned_at' => now(), 'updated_at' => now(),
                ]);

                return true;
            });
        }

        return $count;
    }

    public function fundAdvertisingCampaign(string $storeId, string $campaignId): array
    {
        return DB::transaction(function () use ($storeId, $campaignId): array {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->firstOrFail();
            $campaign = DB::table('advertising_campaigns')->where('store_id', $storeId)->where('id', $campaignId)->lockForUpdate()->firstOrFail();
            if ($campaign->status === AdvertisingCampaignStatus::PendingModeration->value) {
                return ['id' => $campaignId, 'status' => $campaign->status];
            }
            if ($campaign->status !== AdvertisingCampaignStatus::Draft->value || now()->gte($campaign->ends_at)) {
                throw new AdvertisingCampaignNotEditableException;
            }
            if ($campaign->product_id !== null) {
                DB::table('products')->where('store_id', $storeId)->where('id', $campaign->product_id)->firstOrFail();
            }
            $wallet = collect($this->ledger->getStoreWallet($storeId))->firstWhere('currency', $campaign->currency);
            if ((int) $campaign->budget_minor <= 0 || (int) ($wallet['withdrawable'] ?? 0) < (int) $campaign->budget_minor) {
                throw new WithdrawalUnavailableException;
            }
            $amount = Money::fromMinorUnits((int) $campaign->budget_minor, $campaign->currency);
            $this->postings->postLedgerTransaction($storeId, 'campaign-fund-'.$campaignId, 'campaign-fund-'.$campaignId,
                LedgerTransactionType::CampaignFunded, [
                    new LedgerLine(LedgerAccountType::StoreWithdrawable, LedgerEntryDirection::Debit, $amount),
                    new LedgerLine(LedgerAccountType::AdvertisingPrepaid, LedgerEntryDirection::Credit, $amount),
                ]);
            DB::table('advertising_campaigns')->where('id', $campaignId)->update([
                'status' => AdvertisingCampaignStatus::PendingModeration->value, 'updated_at' => now(),
            ]);

            return ['id' => $campaignId, 'status' => AdvertisingCampaignStatus::PendingModeration->value];
        });
    }

    public function moderateAdvertisingCampaign(string $campaignId, string $actorId, bool $approved, string $reason): array
    {
        return DB::transaction(function () use ($campaignId, $actorId, $approved, $reason): array {
            $reference = DB::table('advertising_campaigns')->where('id', $campaignId)->firstOrFail();
            DB::table('stores')->where('id', $reference->store_id)->lockForUpdate()->firstOrFail();
            $campaign = DB::table('advertising_campaigns')->where('id', $campaignId)->lockForUpdate()->firstOrFail();
            $decision = DB::table('advertising_campaign_moderations')->where('campaign_id', $campaignId)->first();
            if ($decision !== null) {
                if ((bool) $decision->approved !== $approved) {
                    throw new AdvertisingCampaignNotEditableException;
                }

                return ['id' => $campaignId, 'status' => $campaign->status];
            }
            if ($campaign->status !== AdvertisingCampaignStatus::PendingModeration->value) {
                throw new AdvertisingCampaignNotEditableException;
            }
            $cost = $approved ? $this->configuration->getUnitCost(AdvertisingObjective::from($campaign->objective)) : 0;
            if ($approved && ($cost <= 0 || $cost > (int) $campaign->budget_minor || now()->gte($campaign->ends_at))) {
                throw new AdvertisingCampaignNotEditableException;
            }
            $status = $approved
                ? (now()->gte($campaign->starts_at) ? AdvertisingCampaignStatus::Active : AdvertisingCampaignStatus::Approved)
                : AdvertisingCampaignStatus::Rejected;
            if (! $approved) {
                $amount = Money::fromMinorUnits((int) $campaign->budget_minor, $campaign->currency);
                $this->postings->postLedgerTransaction($campaign->store_id, 'campaign-reject-'.$campaignId, 'campaign-reject-'.$campaignId,
                    LedgerTransactionType::CampaignBudgetReturned, [
                        new LedgerLine(LedgerAccountType::AdvertisingPrepaid, LedgerEntryDirection::Debit, $amount),
                        new LedgerLine(LedgerAccountType::StoreWithdrawable, LedgerEntryDirection::Credit, $amount),
                    ]);
            }
            DB::table('advertising_campaign_moderations')->insert(['id' => (string) Str::uuid(), 'campaign_id' => $campaignId,
                'actor_id' => $actorId, 'approved' => $approved, 'reason' => $reason, 'created_at' => now()]);
            DB::table('advertising_campaigns')->where('id', $campaignId)->update(['status' => $status->value, 'unit_cost_minor' => $cost ?: null, 'updated_at' => now()]);

            return ['id' => $campaignId, 'status' => $status->value];
        });
    }

    public function createAdvertisingCampaign(string $storeId, array $data): array
    {
        return DB::transaction(function () use ($storeId, $data): array {
            if (isset($data['productId'])) {
                DB::table('products')->where('store_id', $storeId)->where('id', $data['productId'])->lockForUpdate()->firstOrFail();
            }
            $id = (string) Str::uuid();
            DB::table('advertising_campaigns')->insert(['id' => $id, 'store_id' => $storeId, 'product_id' => $data['productId'] ?? null,
                'name' => $data['name'], 'objective' => $data['objective'], 'status' => AdvertisingCampaignStatus::Draft->value,
                'budget_minor' => $data['budget']['amountMinor'], 'currency' => $data['budget']['currency'],
                'starts_at' => $data['startsAt'], 'ends_at' => $data['endsAt'], 'created_at' => now(), 'updated_at' => now()]);
            foreach ($data['placements'] as $placement) {
                DB::table('advertising_campaign_placements')->insert(['campaign_id' => $id, 'placement' => $placement]);
            }

            return ['id' => $id, 'status' => AdvertisingCampaignStatus::Draft->value];
        });
    }

    public function updateAdvertisingCampaign(string $storeId, string $campaignId, array $data): array
    {
        return DB::transaction(function () use ($storeId, $campaignId, $data): array {
            $campaign = DB::table('advertising_campaigns')->where('store_id', $storeId)->where('id', $campaignId)->lockForUpdate()->firstOrFail();
            if ($campaign->status !== AdvertisingCampaignStatus::Draft->value) {
                throw new AdvertisingCampaignNotEditableException;
            }
            if (isset($data['productId'])) {
                DB::table('products')->where('store_id', $storeId)->where('id', $data['productId'])->lockForUpdate()->firstOrFail();
            }
            DB::table('advertising_campaigns')->where('store_id', $storeId)->where('id', $campaignId)->update([
                'product_id' => $data['productId'] ?? null, 'name' => $data['name'], 'objective' => $data['objective'],
                'budget_minor' => $data['budget']['amountMinor'], 'currency' => $data['budget']['currency'],
                'starts_at' => $data['startsAt'], 'ends_at' => $data['endsAt'], 'updated_at' => now(),
            ]);
            DB::table('advertising_campaign_placements')->where('campaign_id', $campaignId)->delete();
            foreach ($data['placements'] as $placement) {
                DB::table('advertising_campaign_placements')->insert(['campaign_id' => $campaignId, 'placement' => $placement]);
            }

            return ['id' => $campaignId, 'status' => $campaign->status];
        });
    }

    public function getAdvertisingCampaigns(string $storeId): array
    {
        return DB::table('advertising_campaigns')->where('store_id', $storeId)->orderByDesc('created_at')->limit(100)->get()->all();
    }
}
