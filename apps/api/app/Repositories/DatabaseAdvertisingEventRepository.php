<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Dtos\Payments\LedgerLine;
use App\Enums\AdvertisingCampaignStatus;
use App\Enums\AdvertisingEventType;
use App\Enums\LedgerAccountType;
use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionType;
use App\Errors\AdvertisingEventUnavailableException;
use App\Interfaces\AdvertisingEventRepositoryInterface;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\Money;
use App\Utils\AdvertisingServingToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class DatabaseAdvertisingEventRepository implements AdvertisingEventRepositoryInterface
{
    public function __construct(private AdvertisingServingToken $tokens, private PostLedgerTransactionCommand $postings) {}

    public function recordAdvertisingEvent(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $reference = DB::table('advertising_campaigns')->where('id', $data['campaignId'])->first();
            if ($reference === null) {
                throw new AdvertisingEventUnavailableException;
            }
            $store = DB::table('stores')->where('id', $reference->store_id)->lockForUpdate()->firstOrFail();
            if ($store->publication_status !== StorePublicationStatus::Published->value) {
                throw new AdvertisingEventUnavailableException;
            }
            $campaign = DB::table('advertising_campaigns')->where('id', $data['campaignId'])->lockForUpdate()->firstOrFail();
            if ($campaign->product_id !== null && ! DB::table('products')->where('store_id', $campaign->store_id)
                ->where('id', $campaign->product_id)->where('status', ProductStatus::Published->value)->exists()) {
                throw new AdvertisingEventUnavailableException;
            }
            $existing = DB::table('advertising_events')->where('campaign_id', $campaign->id)->where('client_event_id', $data['eventId'])->first();
            $impressionId = $data['impressionId'] ?? null;
            if ($existing !== null) {
                if ($existing->type !== $data['type'] || $existing->placement !== $data['placement'] || $existing->impression_id !== $impressionId) {
                    throw new AdvertisingEventUnavailableException;
                }

                return ['id' => $existing->id];
            }
            if ($campaign->status !== AdvertisingCampaignStatus::Active->value || $campaign->unit_cost_minor === null
                || now()->lt($campaign->starts_at) || now()->gte($campaign->ends_at)
                || ! DB::table('advertising_campaign_placements')->where('campaign_id', $campaign->id)
                    ->where('placement', $data['placement'])->exists()) {
                throw new AdvertisingEventUnavailableException;
            }
            $isClick = $data['type'] === AdvertisingEventType::Click->value;
            $tokenId = null;
            if ($isClick) {
                if (! DB::table('advertising_events')->where('id', $impressionId)->where('campaign_id', $campaign->id)
                    ->where('placement', $data['placement'])->where('type', AdvertisingEventType::Impression->value)->exists()
                    || DB::table('advertising_events')->where('impression_id', $impressionId)->where('type', AdvertisingEventType::Click->value)->exists()) {
                    throw new AdvertisingEventUnavailableException;
                }
            } else {
                $tokenId = $this->tokens->verify($data['servingToken'], $campaign->id, $data['placement']);
                if (DB::table('advertising_events')->where('serving_token_id', $tokenId)->exists()) {
                    throw new AdvertisingEventUnavailableException;
                }
            }
            $billable = $campaign->objective === \App\Enums\AdvertisingObjective::Awareness->value ? ! $isClick : $isClick;
            $cost = $billable ? (int) $campaign->unit_cost_minor : 0;
            $remaining = (int) $campaign->budget_minor - (int) $campaign->spent_minor;
            if (($cost <= 0 && $billable) || $cost > $remaining) {
                throw new AdvertisingEventUnavailableException;
            }
            $id = (string) Str::uuid();
            DB::table('advertising_events')->insert(['id' => $id, 'campaign_id' => $campaign->id,
                'client_event_id' => $data['eventId'], 'type' => $data['type'], 'placement' => $data['placement'],
                'impression_id' => $impressionId, 'serving_token_id' => $tokenId, 'charged_minor' => $cost, 'created_at' => now()]);
            if ($cost > 0) {
                $amount = Money::fromMinorUnits($cost, $campaign->currency);
                $this->postings->postLedgerTransaction($campaign->store_id, 'advertising-event-'.$id, 'advertising-event-'.$id,
                    LedgerTransactionType::CampaignBilled, [
                        new LedgerLine(LedgerAccountType::AdvertisingPrepaid, LedgerEntryDirection::Debit, $amount),
                        new LedgerLine(LedgerAccountType::PlatformAdvertisingRevenue, LedgerEntryDirection::Credit, $amount),
                    ]);
                $spent = (int) $campaign->spent_minor + $cost;
                $status = $remaining - $cost < (int) $campaign->unit_cost_minor
                    ? AdvertisingCampaignStatus::Exhausted->value : AdvertisingCampaignStatus::Active->value;
                DB::table('advertising_campaigns')->where('id', $campaign->id)->update(['spent_minor' => $spent, 'status' => $status, 'updated_at' => now()]);
            }

            return ['id' => $id];
        });
    }
}
