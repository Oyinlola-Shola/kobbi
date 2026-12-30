<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Enums\ProcessingFeePayer;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\StoreBillingProviderInterface;
use App\Models\Store;
use App\Models\User;
use App\Services\StoreBilling\Commands\CompleteStoreOpeningPaymentCommand;
use App\Services\StoreVerification\Queries\GetSellerVerificationQuery;
use App\Types\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreOpeningPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_pay_once_and_only_verified_funds_unlock_the_store(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active]);
        config(['kobbi.store_billing.opening_fee_minor' => 100000, 'payments.checkout_success_url' => 'https://example.com/success',
            'payments.checkout_cancel_url' => 'https://example.com/cancel']);
        $provider = \Mockery::mock(StoreBillingProviderInterface::class);
        $provider->shouldReceive('initializePlatformPayment')->once()->andReturn(
            new PaymentInitializationResult('chk_opening', 'https://example.com/checkout', null));
        $provider->shouldReceive('verifyPlatformPayment')->once()->andReturn(null);
        $this->app->instance(StoreBillingProviderInterface::class, $provider);
        Sanctum::actingAs($owner);
        $path = "/api/v1/stores/$store->id/opening-payment";
        $verification = app(GetSellerVerificationQuery::class);
        $this->assertContains('store_opening_fee_unpaid', $verification->getSellerVerification($store->id, $owner)['sellingBlockers']);
        $response = $this->postJson($path)->assertOk()->assertJsonPath('data.status', 'pending');
        $id = $response->json('data.id');
        $this->postJson($path)->assertOk()->assertJsonPath('data.id', $id);
        $complete = app(CompleteStoreOpeningPaymentCommand::class);
        $this->assertFalse($complete->completeStoreOpeningPayment($id));
        $this->assertDatabaseMissing('ledger_transactions', ['reference' => 'store-opening:'.$id]);
        $amount = Money::fromMinorUnits(100000, 'NGN');
        $provider->shouldReceive('verifyPlatformPayment')->once()->with('chk_opening', $id, \Mockery::type(Money::class))
            ->andReturn(new VerifiedPaymentTransaction('pay_opening', 'chk_opening', $id, 'succeeded', true, $amount, $amount,
                null, Money::fromMinorUnits(1000, 'NGN'), ProcessingFeePayer::KobbiPlatform, now()->toDateTimeImmutable()));
        $this->assertTrue($complete->completeStoreOpeningPayment($id));
        $this->assertFalse($complete->completeStoreOpeningPayment($id));
        $this->getJson($path)->assertOk()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.checkoutUrl', null);
        $this->assertNotContains('store_opening_fee_unpaid', $verification->getSellerVerification($store->id, $owner)['sellingBlockers']);
        $this->assertDatabaseHas('ledger_transactions', ['reference' => 'store-opening:'.$id]);
        $this->assertDatabaseHas('ledger_accounts', ['type' => 'platform_store_billing_revenue']);
    }

    public function test_opening_payment_requires_the_store_owner_and_configured_fee(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active]);
        $path = "/api/v1/stores/$store->id/opening-payment";
        $this->postJson($path)->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create());
        $this->postJson($path)->assertNotFound();
        $this->getJson($path)->assertNotFound();
        Sanctum::actingAs($owner);
        config(['kobbi.store_billing.opening_fee_minor' => 0]);
        $this->postJson($path)->assertConflict();
        $this->assertDatabaseCount('store_opening_payments', 0);
    }
}
