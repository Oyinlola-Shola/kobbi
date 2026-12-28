<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\StoreMemberStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class SellerOnboardingTest extends TestCase
{
    use RefreshDatabase;
    use SellerVerificationFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureSellerProvider();
    }

    public function test_owner_can_provision_and_resume_without_creating_another_account(): void
    {
        $this->fakeSellerProvider();
        $owner = User::factory()->create();
        $store = $this->createOwnedStore($owner);
        Sanctum::actingAs($owner);

        $this->postJson("/api/v1/stores/{$store->id}/onboarding-links", ['country' => 'NG'])
            ->assertOk()->assertHeader('Cache-Control')
            ->assertJsonPath('data.onboardingUrl', 'https://connect.bachs.io/link');
        $this->postJson("/api/v1/stores/{$store->id}/onboarding-links", ['country' => 'NG'])->assertOk();

        $this->assertDatabaseHas('store_connected_accounts', [
            'store_id' => $store->id, 'provider_account_reference' => 'acct_seller',
            'provisioning_status' => 'provisioned', 'contact_email' => $owner->email,
            'idempotency_key' => 'kobbi-store-account-'.$store->id, 'country' => 'NG',
        ]);
        Http::assertSentCount(9);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sandbox-api.bachs.io/v1/accounts'
            && $request->hasHeader('Idempotency-Key', 'kobbi-store-account-'.$store->id)
            && $request['dashboard_features'] === ['payout_schedule' => false, 'manual_payouts' => false, 'change_payout_destination' => false, 'refunds' => false]
            && ! isset($request['metadata']));
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/v1/balance_settings')
            && $request->method() === 'POST'
            && $request->hasHeader('X-Account-Id', 'acct_seller')
            && $request['schedule_by_currency'] === ['NGN' => ['interval' => 'manual']]);
    }

    public function test_cross_store_inactive_members_and_guests_are_denied_before_provider_calls(): void
    {
        $this->fakeSellerProvider();
        $owner = User::factory()->create();
        $store = $this->createOwnedStore($owner);
        $url = "/api/v1/stores/{$store->id}/onboarding-links";
        $this->postJson($url, ['country' => 'NG'])->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create());
        $this->postJson($url, ['country' => 'NG'])->assertNotFound();
        $this->getJson("/api/v1/stores/{$store->id}/verification")->assertNotFound();
        $store->memberships()->update(['status' => StoreMemberStatus::Inactive]);
        Sanctum::actingAs($owner);
        $this->postJson($url, ['country' => 'NG'])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_spoofed_state_and_untrusted_urls_are_rejected(): void
    {
        $owner = User::factory()->create();
        $store = $this->createOwnedStore($owner);
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/stores/{$store->id}/onboarding-links", [
            'country' => 'NG', 'canSell' => true, 'connectedAccountId' => 'acct_fake',
            'returnUrl' => 'https://attacker.example', 'verificationStatus' => 'active',
        ])->assertUnprocessable()->assertApiValidationErrors(['canSell', 'connectedAccountId', 'returnUrl', 'verificationStatus']);
        $this->assertDatabaseCount('store_connected_accounts', 0);
    }

    public function test_failed_or_uncertain_creation_is_never_blindly_retried(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/accounts' => Http::response(['detail' => 'timeout'], 503)]);
        $owner = User::factory()->create();
        $store = $this->createOwnedStore($owner);
        Sanctum::actingAs($owner);
        $url = "/api/v1/stores/{$store->id}/onboarding-links";

        $this->postJson($url, ['country' => 'NG'])->assertStatus(502);
        $this->postJson($url, ['country' => 'NG'])->assertStatus(409)
            ->assertJsonPath('error.code', 'STORE_ACCOUNT_PROVISIONING_UNRESOLVED');
        $this->getJson("/api/v1/stores/{$store->id}/verification")
            ->assertOk()->assertJsonPath('data.canSell', false)->assertJsonPath('data.provisioningStatus', 'provisioning');
        $this->assertDatabaseHas('store_connected_accounts', [
            'store_id' => $store->id, 'provider_account_reference' => null, 'provisioning_status' => 'provisioning',
        ]);
        Http::assertSentCount(1);
    }

    public function test_manual_schedule_must_be_read_back_before_creating_link(): void
    {
        $this->fakeSellerProvider(interval: 'daily');
        $owner = User::factory()->create();
        $store = $this->createOwnedStore($owner);
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/stores/{$store->id}/onboarding-links", ['country' => 'NG'])
            ->assertStatus(409)->assertJsonPath('error.code', 'STORE_PAYOUT_SCHEDULE_NOT_MANUAL');
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/account-links'));
    }

    public function test_unsafe_dashboard_controls_prevent_onboarding_links(): void
    {
        $this->fakeSellerProvider(safe: false);
        $owner = User::factory()->create();
        $store = $this->createOwnedStore($owner);
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/stores/{$store->id}/onboarding-links", ['country' => 'NG'])
            ->assertStatus(409)->assertJsonPath('error.code', 'STORE_ACCOUNT_CONFIGURATION_UNSAFE');
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/account-links'));
    }
}
