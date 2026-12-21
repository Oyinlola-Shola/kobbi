<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\PaymentTransactionStatus;
use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_reserves_stock_once_and_rejects_key_reuse(): void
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
        $this->postJson('/api/v1/checkout', $body, $headers)->assertCreated()->assertJsonPath('data.id', $order);
        $body['deliveryAddressId'] = (string) Str::uuid();
        $this->postJson('/api/v1/checkout', $body, $headers)->assertConflict()
            ->assertJsonPath('error.code', 'IDEMPOTENCY_CONFLICT');
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant, 'quantity_reserved' => 2]);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('stock_reservations', 1);
        $this->postJson('/api/v1/orders/'.$order.'/cancellation')->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant, 'quantity_reserved' => 0]);
        Sanctum::actingAs($seller);
        $this->getJson('/api/v1/stores/'.$store.'/orders')->assertOk()->assertJsonPath('data.0.id', $order);
        $this->getJson('/api/v1/stores/'.$store.'/orders/'.$order)->assertOk()->assertJsonPath('data.id', $order);
        $payment = (string) Str::uuid();
        DB::table('payment_transactions')->insert([
            'id' => $payment, 'order_id' => $order, 'store_id' => $store, 'provider_reference' => (string) Str::uuid(),
            'status' => PaymentTransactionStatus::Pending->value, 'amount_minor' => 2200, 'currency' => 'NGN', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->getJson('/api/v1/payments/'.$payment)->assertNotFound();
    }
    public function test_expiry_releases_only_unclaimed_orders(): void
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
        $command = app(\App\Services\Orders\Commands\ExpireUnpaidOrdersCommand::class);
        $this->assertSame(0, $command->expireUnpaidOrders());
        $this->travel(31)->minutes();
        $this->assertSame(1, $command->expireUnpaidOrders());
        $this->assertSame(0, $command->expireUnpaidOrders());
        $this->assertDatabaseHas('orders', ['id' => $order, 'status' => 'cancelled']);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant, 'quantity_reserved' => 0]);
    }

}
