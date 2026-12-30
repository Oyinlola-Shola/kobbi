<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Services\Payments\Commands\ProcessPaymentWebhooksCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class CheckoutExpirationTest extends TestCase
{
    use RefreshDatabase;
    use CheckoutFixtures;

    public function test_expired_checkout_releases_only_after_provider_confirms_no_payment_can_complete(): void
    {
        [$buyer, , $store, $cart, $address, $option, $variant] = $this->fixture();
        $this->enableEligibility();
        config(['payments.providers.bachs.base_url' => 'https://sandbox-api.bachs.io',
            'payments.providers.bachs.secret_key' => 'sk_sandbox_test',
            'payments.providers.bachs.webhook_secret' => 'test-secret',
            'payments.providers.bachs.platform_account_reference' => 'acct_platform',
            'payments.checkout_success_url' => 'https://example.com/success',
            'payments.checkout_cancel_url' => 'https://example.com/cancel']);
        \Illuminate\Support\Facades\DB::table('store_connected_accounts')->insert([
            'store_id' => $store->id, 'provider_account_reference' => 'acct_store', 'provisioning_status' => 'provisioned',
            'idempotency_key' => 'account-key', 'contact_email' => $buyer->email, 'display_name' => 'Store',
            'country' => 'NG', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $chargeStatus = 'processing';
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use (&$chargeStatus) {
            if ($request->method() === 'POST') {
                return Http::response(['checkout_id' => 'chk_test', 'checkout_url' => 'https://example.com/pay'], 201);
            }
            $reference = \App\Models\MarketplacePayment::query()->firstOrFail()->reference;

            return Http::response(['checkout_id' => 'chk_test', 'reference' => $reference, 'status' => 'expired',
                'payment_status' => null, 'amount' => '26.00', 'currency' => 'NGN', 'charge' => ['status' => $chargeStatus]]);
        });
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($buyer);
        $order = $this->postJson('/api/v1/checkout', ['cartId' => $cart->id, 'addressId' => $address->id,
            'deliveryOptionId' => $option->id], ['Idempotency-Key' => 'checkout'])->assertCreated()->json('data.id');
        $payment = $this->postJson('/api/v1/payments', ['orderId' => $order], ['Idempotency-Key' => 'payment'])
            ->assertOk()->json('data.id');
        $this->expireEvent('evt_pending');
        app(ProcessPaymentWebhooksCommand::class)->processPaymentWebhooks();
        $this->assertDatabaseHas('orders', ['id' => $order, 'status' => 'awaiting_payment']);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_reserved' => 2]);
        $chargeStatus = 'expired';
        $this->expireEvent('evt_terminal');
        app(ProcessPaymentWebhooksCommand::class)->processPaymentWebhooks();
        $this->expireEvent('evt_terminal');
        app(ProcessPaymentWebhooksCommand::class)->processPaymentWebhooks();
        $this->assertDatabaseHas('orders', ['id' => $order, 'status' => 'expired']);
        $this->assertDatabaseHas('marketplace_payments', ['id' => $payment, 'status' => 'failed']);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_reserved' => 0]);
        $this->assertDatabaseCount('ledger_transactions', 0);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET' && ! $request->hasHeader('X-Account-Id'));
    }

    public function test_accepted_partial_payment_requires_review_without_posting_funds(): void
    {
        [$buyer, , $store, $cart, $address, $option, $variant] = $this->fixture();
        $this->enableEligibility();
        config(['payments.providers.bachs.base_url' => 'https://sandbox-api.bachs.io',
            'payments.providers.bachs.secret_key' => 'sk_sandbox_test',
            'payments.providers.bachs.webhook_secret' => 'test-secret',
            'payments.providers.bachs.platform_account_reference' => 'acct_platform',
            'payments.checkout_success_url' => 'https://example.com/success',
            'payments.checkout_cancel_url' => 'https://example.com/cancel']);
        \Illuminate\Support\Facades\DB::table('store_connected_accounts')->insert([
            'store_id' => $store->id, 'provider_account_reference' => 'acct_store', 'provisioning_status' => 'provisioned',
            'idempotency_key' => 'account-key', 'contact_email' => $buyer->email, 'display_name' => 'Store',
            'country' => 'NG', 'created_at' => now(), 'updated_at' => now(),
        ]);
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if ($request->method() === 'POST') {
                return Http::response(['checkout_id' => 'chk_test', 'checkout_url' => 'https://example.com/pay'], 201);
            }
            $payment = \App\Models\MarketplacePayment::query()->firstOrFail();

            return Http::response(['payment_id' => 'ch_test', 'checkout_id' => 'chk_test', 'reference' => $payment->reference,
                'status' => 'accepted', 'amount' => '26.00', 'amount_paid' => '25.00', 'currency' => 'NGN']);
        });
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($buyer);
        $order = $this->postJson('/api/v1/checkout', ['cartId' => $cart->id, 'addressId' => $address->id,
            'deliveryOptionId' => $option->id], ['Idempotency-Key' => 'checkout'])->assertCreated()->json('data.id');
        $payment = $this->postJson('/api/v1/payments', ['orderId' => $order], ['Idempotency-Key' => 'payment'])
            ->assertOk()->json('data.id');
        $body = json_encode(['id' => 'evt_partial', 'type' => 'collection.succeeded', 'created_at' => now()->toIso8601String(),
            'account' => 'acct_platform', 'data' => ['checkout_id' => 'chk_test', 'charge_id' => 'ch_test']], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $headers = ['X-Bachs-Signature-V2' => 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, 'test-secret')];
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], $this->transformHeadersToServerVars($headers), $body)->assertAccepted();
        app(ProcessPaymentWebhooksCommand::class)->processPaymentWebhooks();
        $this->assertDatabaseHas('marketplace_payments', ['id' => $payment, 'status' => 'review']);
        $this->assertDatabaseHas('payment_webhook_events', ['provider_event_id' => 'evt_partial', 'status' => 'review']);
        $this->assertDatabaseCount('ledger_transactions', 0);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_reserved' => 2]);
    }

    private function expireEvent(string $id): void
    {
        $body = json_encode(['id' => $id, 'type' => 'checkout.expired', 'created_at' => now()->toIso8601String(),
            'data' => ['checkout_id' => 'chk_test']], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $headers = ['X-Bachs-Signature-V2' => 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, 'test-secret')];
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], $this->transformHeadersToServerVars($headers), $body)->assertAccepted();
    }
}
