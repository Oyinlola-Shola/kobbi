<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class StoreAdvertisingCampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_campaigns_require_store_permission_and_start_as_drafts(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Advertiser'])->assertCreated()->json('data.id');
        $url = '/api/v1/stores/'.$store.'/advertising/campaigns';
        $body = ['name' => 'Launch', 'objective' => 'traffic', 'placements' => ['search'],
            'budget' => ['amountMinor' => 10000, 'currency' => 'NGN'], 'startsAt' => '2027-01-01T00:00:00Z',
            'endsAt' => '2027-02-01T00:00:00Z'];
        $id = $this->postJson($url, $body)->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');
        $this->putJson($url.'/'.$id, array_merge($body, ['name' => 'Updated']))->assertOk();
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Updated');
        $this->postJson($url, $body + ['status' => 'active'])->assertUnprocessable();
        Sanctum::actingAs(User::factory()->create());
        $this->getJson($url)->assertForbidden();
        $this->postJson($url, $body)->assertForbidden();
    }
    public function test_funded_moderated_campaign_serves_and_bills_only_verified_events(): void
    {
        \Illuminate\Support\Facades\RateLimiter::for('authenticated-api', fn () => \Illuminate\Cache\RateLimiting\Limit::none());
        config(['kobbi.advertising.click_cost_minor' => 100]);
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Campaign store'])->assertCreated()->json('data.id');
        DB::table('stores')->where('id', $store)->update(['publication_status' => 'published']);
        $amount = \App\Types\Money::fromMinorUnits(20000, 'NGN');
        app(\App\Services\Wallets\Commands\PostLedgerTransactionCommand::class)->postLedgerTransaction(
            $store, 'test-funds', 'test-funds', \App\Enums\LedgerTransactionType::BuyerPaymentVerified, [
                new \App\Dtos\Payments\LedgerLine(\App\Enums\LedgerAccountType::ProviderClearing, \App\Enums\LedgerEntryDirection::Debit, $amount),
                new \App\Dtos\Payments\LedgerLine(\App\Enums\LedgerAccountType::StoreWithdrawable, \App\Enums\LedgerEntryDirection::Credit, $amount),
            ],
        );
        $base = '/api/v1/stores/'.$store.'/advertising/campaigns';
        $campaign = $this->postJson($base, [
            'name' => 'Launch', 'objective' => 'traffic', 'placements' => ['search'],
            'budget' => ['amountMinor' => 1000, 'currency' => 'NGN'], 'startsAt' => now()->subDay()->toIso8601String(),
            'endsAt' => now()->addDay()->toIso8601String(),
        ])->assertCreated()->json('data.id');
        $this->postJson($base.'/'.$campaign.'/fund')->assertOk()->assertJsonPath('data.status', 'pending_moderation');
        $this->postJson($base.'/'.$campaign.'/fund')->assertOk();
        $this->getJson('/api/v1/advertising/sponsored?placement=search&q=Campaign')->assertOk()->assertJsonCount(0, 'data');
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);
        $moderate = '/api/v1/administration/advertising/campaigns/'.$campaign.'/moderation';
        $decision = ['approved' => true, 'reason' => 'Reviewed'];
        $this->postJson($moderate, $decision)->assertForbidden();
        DB::table('platform_user_permissions')->insert(['user_id' => $admin->id,
            'permission' => \App\Enums\PlatformPermission::AdvertisingModerate->value, 'created_at' => now()]);
        $this->postJson($moderate, $decision)->assertOk()->assertJsonPath('data.status', 'active');
        $ad = $this->getJson('/api/v1/advertising/sponsored?placement=search&q=Campaign')->assertOk()
            ->assertJsonPath('data.0.isSponsored', true)->json('data.0');
        $event = ['campaignId' => $campaign, 'eventId' => (string) Str::uuid(), 'type' => 'impression',
            'placement' => 'search', 'servingToken' => $ad['servingToken']];
        $impression = $this->postJson('/api/v1/advertising/events', $event)->assertCreated()->json('data.id');
        $this->postJson('/api/v1/advertising/events', $event)->assertCreated()->assertJsonPath('data.id', $impression);
        $this->postJson('/api/v1/advertising/events', array_merge($event, ['eventId' => (string) Str::uuid()]))->assertConflict();
        unset($event['servingToken']);
        $click = array_merge($event, ['eventId' => (string) Str::uuid(), 'type' => 'click', 'impressionId' => $impression]);
        $this->postJson('/api/v1/advertising/events', $click)->assertCreated();
        $this->postJson('/api/v1/advertising/events', array_merge($click, ['eventId' => (string) Str::uuid()]))->assertConflict();
        $this->assertDatabaseHas('advertising_campaigns', ['id' => $campaign, 'spent_minor' => 100]);
        $this->travel(2)->days();
        $this->assertSame(1, app(\App\Services\AdCampaigns\Commands\AdvanceAdvertisingCampaignsCommand::class)->advanceAdvertisingCampaigns());
        $this->assertDatabaseHas('advertising_campaigns', ['id' => $campaign, 'status' => 'expired']);
        $this->assertSame(0, app(\App\Services\AdCampaigns\Commands\AdvanceAdvertisingCampaignsCommand::class)->advanceAdvertisingCampaigns());
    }
}
