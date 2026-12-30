<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\ProviderWebhookEvent;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Enums\ProcessingFeePayer;
use App\Interfaces\PaymentProviderInterface;
use App\Types\Money;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Interfaces\StoreSubscriptionProviderInterface;
use App\Interfaces\StoreOpeningPaymentRepositoryInterface;
use App\Interfaces\StoreSubscriptionRepositoryInterface;
use App\Models\Store;
use App\Models\User;
use App\Services\Payments\Commands\ProcessPaymentWebhooksCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_subscription_controls_access_and_replays_are_safe(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active]);
        config(['kobbi.store_billing.subscription_product' => 'prod_monthly', 'kobbi.store_billing.subscription_amount_minor' => 1000,
            'kobbi.store_billing.subscription_required' => true, 'payments.checkout_success_url' => 'https://example.com/success',
            'payments.checkout_cancel_url' => 'https://example.com/cancel']);
        $provider = \Mockery::mock(StoreSubscriptionProviderInterface::class);
        $provider->shouldReceive('verifyProduct')->once()->with('prod_monthly', 1000)->andReturn(true);
        $provider->shouldReceive('initialize')->once()->andReturn(new PaymentInitializationResult('chk_sub', 'https://example.com/subscribe', null));
        $this->app->instance(StoreSubscriptionProviderInterface::class, $provider);
        Sanctum::actingAs($owner);
        $path = "/api/v1/stores/$store->id/subscription";
        $id = $this->postJson($path)->assertOk()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->postJson($path)->assertOk()->assertJsonPath('data.id', $id);
        $repository = app(StoreSubscriptionRepositoryInterface::class);
        $this->assertFalse($repository->isActive($store->id));
        $record = ['subscription_id' => 'sub_test', 'metadata' => ['kobbi_subscription_id' => $id, 'kobbi_store_id' => $store->id],
            'customer' => ['customer_id' => 'cust_test', 'email' => $owner->email], 'product_id' => 'prod_monthly',
            'status' => 'active', 'amount' => '10.00', 'currency' => 'USD', 'quantity' => 1, 'collection_method' => 'charge_automatically',
            'billing_cycle' => ['interval' => 'month', 'frequency' => 1], 'current_period_end' => now()->addMonth()->toIso8601String(),
            'cancel_at_period_end' => false];
        $provider->shouldReceive('subscription')->with('sub_test')->andReturn($record, [...$record, 'status' => 'past_due'], [...$record, 'status' => 'canceled']);
        $inbox = app(MarketplacePaymentRepositoryInterface::class);
        $worker = app(ProcessPaymentWebhooksCommand::class);
        foreach (['created', 'updated', 'deleted'] as $index => $type) {
            $inbox->receive(new ProviderWebhookEvent('evt_'.$index, 'customer.subscription.'.$type, now()->addSeconds($index)->toDateTimeImmutable(),
                null, ['subscription_id' => 'sub_test']));
            $worker->processPaymentWebhooks();
            $this->assertSame($index === 0, $repository->isActive($store->id));
        }
        $this->getJson($path)->assertOk()->assertJsonPath('data', null);
    }

    public function test_verified_renewal_is_posted_once_to_platform_revenue(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active]);
        $repository = app(StoreSubscriptionRepositoryInterface::class);
        $attempt = $repository->claim($owner, $store->id, 'prod_monthly', 1000);
        $repository->synchronize($attempt->id, ['id' => 'sub_test', 'customer' => 'cust_test', 'status' => 'active',
            'periodEnd' => now()->addMonth(), 'cancelAtPeriodEnd' => false, 'occurredAt' => now()]);
        $amount = Money::fromMinorUnits(1000, 'USD');
        $payment = new VerifiedPaymentTransaction('ch_renewal', null, null, 'succeeded', true, $amount, $amount,
            null, Money::fromMinorUnits(30, 'USD'), ProcessingFeePayer::KobbiPlatform, now()->toDateTimeImmutable(), 'sub_test');
        $provider = \Mockery::mock(PaymentProviderInterface::class);
        $provider->shouldReceive('verifyPaymentTransaction')->twice()->with(null, 'ch_renewal')->andReturn($payment);
        $this->app->instance(PaymentProviderInterface::class, $provider);
        $inbox = app(MarketplacePaymentRepositoryInterface::class);
        $worker = app(ProcessPaymentWebhooksCommand::class);
        foreach (['evt_first', 'evt_duplicate'] as $event) {
            $inbox->receive(new ProviderWebhookEvent($event, 'collection.succeeded', now()->toDateTimeImmutable(),
                null, ['charge_id' => 'ch_renewal']));
            $worker->processPaymentWebhooks();
        }
        $this->assertDatabaseCount('store_subscription_payments', 1);
        $this->assertDatabaseHas('store_subscription_payments', ['payment_reference' => 'ch_renewal', 'amount_minor' => 1000, 'fee_minor' => 30]);
        $this->assertDatabaseHas('ledger_transactions', ['reference' => 'store-subscription-payment:ch_renewal']);
    }

    public function test_verified_expired_checkouts_can_be_replaced_without_losing_history(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active]);
        $openings = app(StoreOpeningPaymentRepositoryInterface::class);
        $subscriptions = app(StoreSubscriptionRepositoryInterface::class);
        $opening = $openings->claim($owner, $store->id, 100000);
        $openings->saveCheckout($opening->id, 'chk_opening', 'https://example.com/opening');
        $subscription = $subscriptions->claim($owner, $store->id, 'prod_monthly', 1000);
        $subscriptions->saveCheckout($subscription->id, 'chk_sub', 'https://example.com/sub');
        $provider = \Mockery::mock(StoreSubscriptionProviderInterface::class);
        $provider->shouldReceive('checkout')->with('chk_opening')->andReturn([
            'checkout_id' => 'chk_opening', 'status' => 'expired', 'payment_status' => null,
            'reference' => $opening->id, 'amount' => '1000.00', 'currency' => 'NGN',
        ]);
        $provider->shouldReceive('checkout')->with('chk_sub')->andReturn([
            'checkout_id' => 'chk_sub', 'status' => 'expired', 'payment_status' => null, 'amount' => '10.00', 'currency' => 'USD',
        ]);
        $this->app->instance(StoreSubscriptionProviderInterface::class, $provider);
        $inbox = app(MarketplacePaymentRepositoryInterface::class);
        $worker = app(ProcessPaymentWebhooksCommand::class);
        foreach (['chk_opening', 'chk_sub'] as $reference) {
            $inbox->receive(new ProviderWebhookEvent('evt_'.$reference, 'checkout.expired', now()->toDateTimeImmutable(),
                null, ['checkout_id' => $reference]));
            $worker->processPaymentWebhooks();
        }
        $this->assertDatabaseHas('store_opening_payments', ['id' => $opening->id, 'status' => 'expired']);
        $this->assertDatabaseHas('store_subscriptions', ['id' => $subscription->id, 'status' => 'canceled']);
        $this->assertNotSame($opening->id, $openings->claim($owner, $store->id, 100000)->id);
        $this->assertNotSame($subscription->id, $subscriptions->claim($owner, $store->id, 'prod_monthly', 1000)->id);
    }

    public function test_billing_portal_requires_current_owner_and_password(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active]);
        $repository = app(StoreSubscriptionRepositoryInterface::class);
        $attempt = $repository->claim($owner, $store->id, 'prod_monthly', 1000);
        $repository->synchronize($attempt->id, ['id' => 'sub_test', 'customer' => 'cust_test', 'status' => 'active',
            'periodEnd' => now()->addMonth(), 'cancelAtPeriodEnd' => false, 'occurredAt' => now()]);
        $provider = \Mockery::mock(StoreSubscriptionProviderInterface::class);
        $provider->shouldReceive('portal')->once()->with('cust_test', \Mockery::type('string'))->andReturn('https://portal.example/session');
        $this->app->instance(StoreSubscriptionProviderInterface::class, $provider);
        $path = "/api/v1/stores/$store->id/subscription/portal";
        Sanctum::actingAs(User::factory()->create());
        $this->postJson($path, ['password' => 'password'])->assertNotFound();
        Sanctum::actingAs($owner);
        $this->postJson($path, ['password' => 'incorrect'])->assertUnprocessable();
        $this->postJson($path, ['password' => 'password'])->assertOk()->assertJsonPath('data.url', 'https://portal.example/session');
    }

    public function test_subscription_is_owner_scoped(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/stores/$store->id/subscription")->assertNotFound();
        $this->postJson("/api/v1/stores/$store->id/subscription")->assertNotFound();
    }
}
