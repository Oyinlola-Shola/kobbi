<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class OrderReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_receipt_requires_delivery_and_is_idempotent(): void
    {
        RateLimiter::for('authenticated-api', fn () => Limit::none());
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
        Sanctum::actingAs($buyer);
        $url = '/api/v1/orders/'.$order.'/receipt-confirmation';
        $this->postJson($url)->assertConflict();
        DB::table('orders')->where('id', $order)->update(['status' => 'paid']);
        $this->postJson($url)->assertConflict();
        Sanctum::actingAs($seller);
        $this->postJson('/api/v1/stores/'.$store.'/deliveries', ['orderId' => $order, 'carrier' => 'Courier',
            'trackingNumber' => 'TRACK123'])->assertCreated();
        $this->postJson($url)->assertNotFound();
        Sanctum::actingAs($buyer);
        $receipt = $this->postJson($url)->assertOk()->json('data.receipt.id');
        $this->postJson($url)->assertOk()->assertJsonPath('data.receipt.id', $receipt);
        $this->assertDatabaseCount('order_receipts', 1);
        $this->assertDatabaseCount('ledger_transactions', 0);
    }
    public function test_automatic_confirmation_is_opt_in_and_requires_aged_delivery(): void
    {
        RateLimiter::for('authenticated-api', fn () => Limit::none());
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
        Sanctum::actingAs($buyer);
        $url = '/api/v1/orders/'.$order.'/receipt-confirmation';
        $this->postJson($url)->assertConflict();
        DB::table('orders')->where('id', $order)->update(['status' => 'paid']);
        $this->postJson($url)->assertConflict();
        Sanctum::actingAs($seller);
        $this->postJson('/api/v1/stores/'.$store.'/deliveries', ['orderId' => $order, 'carrier' => 'Courier',
            'trackingNumber' => 'TRACK123'])->assertCreated();
        $this->postJson($url)->assertNotFound();
        $command = app(\App\Services\OrderReceipts\Commands\AutomaticallyConfirmOrderReceiptsCommand::class);
        DB::table('deliveries')->where('order_id', $order)->update(['delivered_at' => now()->subDays(8)]);
        $this->assertSame(0, $command->automaticallyConfirmOrderReceipts());
        config(['kobbi.escrow.automatic_receipt_confirmation_enabled' => true]);
        DB::table('deliveries')->where('order_id', $order)->update(['delivered_at' => now()]);
        $this->assertSame(0, $command->automaticallyConfirmOrderReceipts());
        DB::table('deliveries')->where('order_id', $order)->update(['delivered_at' => now()->subDays(8)]);
        $this->assertSame(1, $command->automaticallyConfirmOrderReceipts());
        $this->assertSame(0, $command->automaticallyConfirmOrderReceipts());
        $this->assertDatabaseHas('order_receipts', ['order_id' => $order, 'source' => 'automatic']);
    }

}
