<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Apis\Bachs\BachsWebhookEventParser;
use App\Apis\Bachs\BachsWebhookSignatureVerifier;
use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Enums\ProcessingFeePayer;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\StoreSellingEligibilityInterface;
use App\Models\MarketplaceOrder;
use App\Models\MarketplacePayment;
use App\Services\Payments\Commands\ProcessPaymentWebhooksCommand;
use App\Types\Money;
use App\Models\Cart;
use App\Models\InventoryItem;
use App\Models\MediaFile;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ShippingOption;
use App\Models\Store;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_snapshots_reserves_and_replays_without_cross_user_access(): void
    {
        [$buyer, $other, $store, $cart, $address, $option, $variant] = $this->fixture();
        $this->enableEligibility();
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($buyer);
        $payload = ['cartId' => $cart->id, 'addressId' => $address->id, 'deliveryOptionId' => $option->id];
        $headers = ['Idempotency-Key' => 'checkout-one'];
        $orderId = $this->postJson('/api/v1/checkout', $payload, $headers)->assertCreated()
            ->assertJsonPath('data.totalMinor', 2600)->assertJsonPath('data.commissionMinor', 0)
            ->assertJsonPath('data.items.0.unitPrice.amountMinor', 1200)->json('data.id');
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_reserved' => 2]);
        $this->assertDatabaseCount('order_items', 1);
        $this->postJson('/api/v1/checkout', $payload, $headers)->assertOk()->assertJsonPath('data.id', $orderId);
        $this->postJson('/api/v1/checkout', [...$payload, 'addressId' => $other->id], $headers)->assertConflict();
        Sanctum::actingAs($other);
        $this->getJson("/api/v1/orders/$orderId")->assertNotFound();
        $this->getJson("/api/v1/stores/$store->id/orders/$orderId")->assertNotFound();
        Sanctum::actingAs($buyer);
        $this->postJson("/api/v1/orders/$orderId/cancellation")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson("/api/v1/orders/$orderId/cancellation")->assertOk();
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_reserved' => 0]);
    }

    public function test_failed_checkout_rolls_back_order_and_reservations(): void
    {
        [$buyer, $other, $store, $cart, $address, $option, $variant] = $this->fixture();
        $cart->items()->update(['quantity' => 6]);
        $this->enableEligibility();
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/checkout', ['cartId' => $cart->id, 'addressId' => $address->id, 'deliveryOptionId' => $option->id],
            ['Idempotency-Key' => 'too-many'])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('stock_reservations', 0);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_reserved' => 0]);
    }

    public function test_verified_webhook_posts_once_and_redirect_never_marks_an_order_paid(): void
    {
        [$buyer, , $store, $cart, $address, $option] = $this->fixture();
        $this->enableEligibility();
        config(['payments.providers.bachs.webhook_secret' => 'test-secret',
            'payments.providers.bachs.platform_account_reference' => 'acct_platform',
            'payments.checkout_success_url' => 'https://example.com/success',
            'payments.checkout_cancel_url' => 'https://example.com/cancel']);
        \Illuminate\Support\Facades\DB::table('store_connected_accounts')->insert([
            'store_id' => $store->id,
            'provider_account_reference' => 'acct_store', 'provisioning_status' => 'provisioned',
            'idempotency_key' => 'account-key', 'contact_email' => $buyer->email, 'display_name' => 'Store',
            'country' => 'NG', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $provider = \Mockery::mock(PaymentProviderInterface::class);
        $provider->shouldReceive('initializePayment')->once()->andReturn(new PaymentInitializationResult('chk_test', 'https://example.com/pay', null));
        $provider->shouldReceive('verifyWebhookSignature')->andReturnUsing(fn ($body, $headers) =>
            app(BachsWebhookSignatureVerifier::class)->verifyWebhookSignature($body, $headers));
        $provider->shouldReceive('parseWebhookEvent')->andReturnUsing(fn ($body) => app(BachsWebhookEventParser::class)->parseWebhookEvent($body));
        $provider->shouldReceive('verifyPaymentTransaction')->with(null, 'ch_test')->andReturnUsing(function () {
            $payment = MarketplacePayment::query()->firstOrFail();

            return new VerifiedPaymentTransaction('ch_test', 'chk_test', $payment->reference, 'succeeded', true,
                Money::fromMinorUnits(2600, 'NGN'), Money::fromMinorUnits(2600, 'NGN'), null,
                Money::fromMinorUnits(40, 'NGN'), ProcessingFeePayer::KobbiPlatform, now()->toDateTimeImmutable());
        });
        $this->app->instance(PaymentProviderInterface::class, $provider);
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($buyer);
        $orderId = $this->postJson('/api/v1/checkout', ['cartId' => $cart->id, 'addressId' => $address->id,
            'deliveryOptionId' => $option->id], ['Idempotency-Key' => 'checkout'])->assertCreated()->json('data.id');
        $paymentId = $this->postJson('/api/v1/payments', ['orderId' => $orderId], ['Idempotency-Key' => 'payment'])
            ->assertOk()->json('data.id');
        $this->getJson("/api/v1/payments/$paymentId")->assertOk()->assertJsonPath('data.status', 'initialized');
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'awaiting_payment']);
        $body = json_encode(['id' => 'evt_test', 'type' => 'collection.succeeded', 'created_at' => now()->toIso8601String(),
            'account' => 'acct_platform', 'data' => ['checkout_id' => 'chk_test', 'charge_id' => 'ch_test']], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $headers = ['X-Bachs-Signature-V2' => 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, 'test-secret')];
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], $this->transformHeadersToServerVars($headers), $body)->assertAccepted();
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], $this->transformHeadersToServerVars($headers), $body)->assertAccepted();
        $this->assertDatabaseCount('payment_webhook_events', 1);
        app(ProcessPaymentWebhooksCommand::class)->processPaymentWebhooks();
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'paid']);
        $this->assertDatabaseHas('order_escrows', ['order_id' => $orderId, 'locked_minor' => 2600]);
        $this->assertDatabaseHas('marketplace_payments', ['id' => $paymentId, 'status' => 'verified']);
        $this->assertDatabaseCount('ledger_transactions', 1);
        app(\App\Services\Payments\Commands\ReconcilePaymentFeeCommand::class)->reconcilePaymentFee($orderId, $paymentId);
        app(ProcessPaymentWebhooksCommand::class)->processPaymentWebhooks();
        $this->assertDatabaseCount('ledger_transactions', 2);
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], [], $body)->assertUnauthorized();
        $disputeId = $this->postJson("/api/v1/orders/$orderId/disputes", ['reason' => 'Incorrect item received'])
            ->assertCreated()->json('data.id');
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'disputed']);
        $this->postJson("/api/v1/orders/$orderId/receipt-confirmation")->assertConflict();
        $this->getJson('/api/v1/administration/disputes')->assertForbidden();
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => \App\Enums\PlatformRole::Superadmin])->save();
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/administration/disputes/$disputeId/resolution", [
            'resolution' => 'seller', 'reason' => 'Evidence reviewed', 'password' => 'password',
        ])->assertOk()->assertJsonPath('data.status', 'seller_resolved');
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'paid']);
        $owner = User::query()->findOrFail($store->owner_user_id);
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/stores/$store->id/deliveries", ['orderId' => $orderId, 'action' => 'dispatch'])
            ->assertOk()->assertJsonPath('data.status', 'dispatched');
        $this->postJson("/api/v1/stores/$store->id/deliveries", ['orderId' => $orderId, 'action' => 'deliver'])
            ->assertOk()->assertJsonPath('data.status', 'delivered');
        $this->assertDatabaseHas('order_escrows', ['order_id' => $orderId, 'status' => 'held']);
        $this->postJson("/api/v1/orders/$orderId/receipt-confirmation")->assertNotFound();
        Sanctum::actingAs($buyer);
        $productId = \App\Models\OrderItem::query()->where('order_id', $orderId)->value('product_id');
        $this->postJson("/api/v1/products/$productId/reviews", ['rating' => 5, 'body' => 'Excellent lamp'])->assertNotFound();
        $transfer = \Mockery::mock(\App\Interfaces\FundsTransferProviderInterface::class);
        $reference = null;
        $transfer->shouldReceive('sendFundsFromPlatformToStore')->once()->andReturnUsing(function ($data) use (&$reference) {
            $reference = $data->kobbiTransferReference;

            return new \App\Dtos\FundsTransfers\CompletedFundsTransfer('tr_test', 'paid');
        });
        $lookupCount = 0;
        $transfer->shouldReceive('findTransferForAccount')->twice()->andReturnUsing(function () use (&$reference, &$lookupCount) {
            if (++$lookupCount === 1) {
                return null;
            }
            return new \App\Dtos\FundsTransfers\VerifiedFundsTransfer('tr_test', 'acct_platform', 'acct_store',
                $reference, 'paid', Money::fromMinorUnits(2600, 'NGN'));
        });
        $this->app->instance(\App\Interfaces\FundsTransferProviderInterface::class, $transfer);
        $this->postJson("/api/v1/orders/$orderId/receipt-confirmation")->assertOk()->assertJsonPath('data.status', 'receipt_confirmed');
        $this->assertDatabaseHas('order_escrows', ['order_id' => $orderId, 'status' => 'held']);
        $this->assertDatabaseHas('escrow_transfers', ['status' => 'submitted']);
        app(\App\Services\Escrow\Commands\ReleaseEligibleOrderEscrowCommand::class)->releaseEligibleOrderEscrow($orderId);
        $this->assertDatabaseHas('order_escrows', ['order_id' => $orderId, 'status' => 'released']);
        $reviewId = $this->postJson("/api/v1/products/$productId/reviews", ['rating' => 5, 'body' => 'Excellent lamp'])
            ->assertCreated()->assertJsonPath('data.verifiedPurchase', true)->json('data.id');
        $this->postJson("/api/v1/products/$productId/reviews", ['rating' => 4, 'body' => 'Duplicate'])->assertConflict();
        $this->patchJson("/api/v1/products/$productId/reviews/$reviewId", ['rating' => 4, 'body' => 'Good lamp'])->assertOk();
        $this->getJson("/api/v1/products/$productId/reviews")->assertOk()
            ->assertJsonPath('summary.count', 1)->assertJsonPath('summary.average', 4);
        $this->getJson('/api/v1/search/results?q=Lamp')->assertOk()
            ->assertJsonPath('data.0.rating', 4)->assertJsonPath('data.0.reviewCount', 1);
        $this->getJson('/api/v1/products/compare?'.http_build_query(['productIds' => [$productId, $productId]]))
            ->assertUnprocessable();

    }

    private function enableEligibility(): void
    {
        $this->app->instance(StoreSellingEligibilityInterface::class, new class implements StoreSellingEligibilityInterface {
            public function canSell(string $storeId): bool
            {
                return true;
            }
        });
    }

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store', 'publication_status' => 'published']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => 'owner', 'status' => 'active']);
        $product = Product::query()->create(['store_id' => $store->id, 'name' => 'Lamp', 'slug' => 'lamp', 'description' => 'Lamp', 'status' => 'published']);
        $variant = ProductVariant::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default',
            'price_minor' => 1200, 'currency' => 'NGN', 'is_default' => true, 'status' => 'active']);
        InventoryItem::query()->create(['store_id' => $store->id, 'product_variant_id' => $variant->id, 'quantity_on_hand' => 5, 'quantity_reserved' => 0]);
        $image = MediaFile::query()->create(['user_id' => $owner->id, 'store_id' => $store->id, 'purpose' => 'product_image',
            'owner_type' => 'store', 'owner_id' => $store->id, 'object_key' => 'objects/lamp', 'visibility' => 'public',
            'mime_type' => 'image/webp', 'expected_size' => 600, 'actual_size' => 600, 'status' => 'uploaded',
            'expires_at' => now()->addHour(), 'uploaded_at' => now()]);
        ProductImage::query()->create(['store_id' => $store->id, 'product_id' => $product->id, 'media_file_id' => $image->id, 'sort_order' => 0]);
        $cart = Cart::query()->create(['user_id' => $buyer->id, 'store_id' => $store->id]);
        $cart->items()->create(['store_id' => $store->id, 'product_variant_id' => $variant->id, 'quantity' => 2,
            'price_at_add_minor' => 1200, 'currency_at_add' => 'NGN']);
        $address = UserAddress::query()->create(['user_id' => $buyer->id, 'recipient_name' => 'Buyer', 'phone_number' => '123456789',
            'address_line_1' => 'One street', 'city' => 'Lagos', 'region' => 'Lagos', 'country_code' => 'NG']);
        $option = ShippingOption::query()->create(['store_id' => $store->id, 'name' => 'Delivery', 'country_code' => 'NG',
            'price_minor' => 200, 'currency' => 'NGN', 'active' => true]);

        return [$buyer, $other, $store, $cart, $address, $option, $variant];
    }
}
