<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Services\Payments\Commands\ReconcilePaymentWebhooksCommand;
use Illuminate\Support\Facades\Http;
use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class PaymentReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_webhook_is_reconciled_once_using_provider_verification(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        Sanctum::actingAs($seller);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $product = $this->postJson('/api/v1/stores/'.$store.'/products', [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 1000, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        $variant = DB::table('product_variants')->where('product_id', $product)->value('id');
        DB::table('stores')->where('id', $store)->update(['publication_status' => StorePublicationStatus::Published->value]);
        DB::table('products')->where('id', $product)->update(['status' => ProductStatus::Published->value]);
        DB::table('inventory_items')->where('product_variant_id', $variant)->update(['quantity_on_hand' => 3]);
        $shipping = (string) Str::uuid();
        DB::table('shipping_options')->insert(['id' => $shipping, 'store_id' => $store, 'name' => 'Local',
            'price_minor' => 200, 'currency' => 'NGN', 'is_active' => true]);
        $address = UserAddress::query()->create(['user_id' => $buyer->id, 'recipient_name' => 'Buyer',
            'address_line_1' => '1 Main Street', 'city' => 'Lagos', 'country_code' => 'NG']);
        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/carts/'.$store.'/items', ['variantId' => $variant, 'quantity' => 2])->assertNoContent();
        $cart = DB::table('carts')->where('user_id', $buyer->id)->value('id');
        $body = ['cartId' => $cart, 'deliveryOptionId' => $shipping, 'deliveryAddressId' => $address->id];
        $headers = ['Idempotency-Key' => (string) Str::uuid()];
        $order = $this->postJson('/api/v1/checkout', $body, $headers)->assertCreated()
            ->assertJsonPath('data.total.amountMinor', 2200)->json('data.id');
        config(['payments.commission_basis_points' => 500, 'payments.success_url' => 'https://example.com/success',
            'payments.cancel_url' => 'https://example.com/cancel', 'payments.providers.bachs.secret_key' => 'test']);
        DB::table('store_connected_accounts')->insert(['store_id' => $store, 'provisioning_status' => 'provisioned',
            'provider_account_reference' => 'acct_test', 'idempotency_key' => 'account-'.$store,
            'contact_email' => $seller->email, 'display_name' => 'Seller', 'country' => 'NG']);
        $account = ['id' => 'acct_test', 'responsibilities' => ['losses' => ['collector' => 'platform'], 'fees' => ['collector' => 'platform']],
            'dashboard_features' => ['payout_schedule' => false, 'manual_payouts' => false],
            'capabilities' => ['ngn_card_payments' => ['status' => 'active'], 'ngn_bank_transfer_payments' => ['status' => 'active'],
                'payouts' => ['status' => 'active']]];
        Http::preventStrayRequests();
        Http::fake([
            '*/v1/accounts/acct_test' => Http::response($account),
            '*/v1/balance_settings*' => Http::response(['schedule_by_currency' => ['NGN' => ['interval' => 'manual']]]),
            '*/v1/checkout-sessions' => Http::response(['checkout_id' => 'chk_test', 'checkout_url' => 'https://checkout.example.com/test']),
        ]);
        $this->postJson('/api/v1/payments', ['orderId' => $order])->assertOk()
            ->assertJsonPath('data.redirectUrl', 'https://checkout.example.com/test');
        $this->postJson('/api/v1/payments', ['orderId' => $order])->assertOk();
        $this->assertDatabaseCount('payment_transactions', 1);
        $this->assertDatabaseHas('payment_transactions', ['order_id' => $order, 'commission_minor' => 110]);
        Http::assertSentCount(5);
        $payment = DB::table('payment_transactions')->where('order_id', $order)->first();
        config(['payments.providers.bachs.webhook_secret' => 'test-secret']);
        $body = json_encode(['id' => 'evt_test', 'type' => 'collection.succeeded', 'created_at' => now()->toIso8601String(),
            'account' => 'acct_test', 'data' => ['checkout_id' => 'chk_test', 'reference' => $payment->provider_reference,
                'charge_id' => 'charge_test']], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_BACHS_TIMESTAMP' => $timestamp,
            'HTTP_X_BACHS_SIGNATURE' => hash_hmac('sha256', $timestamp.'.'.$body, 'test-secret')];
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], $headers, $body)->assertNoContent();
        Http::fake(['*/v1/payments/charge_test' => Http::response(['payment_id' => 'charge_test', 'checkout_id' => 'chk_test',
            'reference' => $payment->provider_reference, 'status' => 'succeeded', 'currency' => 'NGN',
            'amount' => '22.00', 'amount_paid' => '22.00', 'platform_fee' => '1.10'])]);
        $command = app(ReconcilePaymentWebhooksCommand::class);
        $this->assertSame(1, $command->reconcilePaymentWebhooks());
        $this->assertSame(0, $command->reconcilePaymentWebhooks());
        $this->assertDatabaseCount('escrow_records', 1);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', ['user_id' => $buyer->id, 'type' => 'order_paid']);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant, 'quantity_on_hand' => 1, 'quantity_reserved' => 0]);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertNotNull(DB::table('stock_reservations')->where('order_id', $order)->value('consumed_at'));
        $this->assertDatabaseHas('orders', ['id' => $order, 'status' => 'paid']);
    }
}
