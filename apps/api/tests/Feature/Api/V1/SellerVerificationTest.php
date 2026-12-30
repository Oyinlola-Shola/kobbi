<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class SellerVerificationTest extends TestCase
{
    use RefreshDatabase;
    use SellerVerificationFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureSellerProvider();
    }

    public function test_unstarted_store_is_not_eligible(): void
    {
        $owner = User::factory()->create();
        $store = $this->createOwnedStore($owner);
        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/stores/{$store->id}/verification")
            ->assertOk()->assertJsonPath('data.provisioningStatus', 'not_started')
            ->assertJsonPath('data.providerReady', false)->assertJsonPath('data.canSell', false);
    }

    public function test_fresh_provider_status_never_enables_selling_without_checkout_integration(): void
    {
        $this->fakeSellerProvider();
        $owner = User::factory()->create();
        $store = $this->createOwnedStore($owner);
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/stores/{$store->id}/onboarding-links", ['country' => 'NG'])->assertOk();
        $this->getJson("/api/v1/stores/{$store->id}/verification")
            ->assertOk()->assertJsonPath('data.manualPayoutsConfirmed', true)
            ->assertJsonPath('data.capabilities.payouts', 'active')
            ->assertJsonPath('data.providerReady', true)->assertJsonPath('data.canSell', false);
    }

    public function test_automatic_platform_payouts_block_escrow_readiness(): void
    {
        $this->fakeSellerProvider(platformInterval: 'daily');
        $owner = User::factory()->create();
        $store = $this->createOwnedStore($owner);
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/stores/{$store->id}/onboarding-links", ['country' => 'NG'])->assertOk();
        $this->getJson("/api/v1/stores/{$store->id}/verification")
            ->assertOk()->assertJsonPath('data.manualPayoutsConfirmed', true)
            ->assertJsonPath('data.platformEscrowReady', false)
            ->assertJsonPath('data.providerReady', false)->assertJsonPath('data.canSell', false);
    }

    public function test_restricted_capabilities_do_not_enable_provider_readiness(): void
    {
        $this->fakeSellerProvider('restricted');
        $owner = User::factory()->create();
        $store = $this->createOwnedStore($owner);
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/stores/{$store->id}/onboarding-links", ['country' => 'NG'])->assertOk();
        $this->getJson("/api/v1/stores/{$store->id}/verification")
            ->assertOk()->assertJsonPath('data.capabilities.payouts', 'restricted')
            ->assertJsonPath('data.providerReady', false)->assertJsonPath('data.canSell', false);
    }
}
