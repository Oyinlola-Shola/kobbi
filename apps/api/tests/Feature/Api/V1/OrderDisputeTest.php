<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\PlatformPermission;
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

final class OrderDisputeTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispute_is_buyer_scoped_and_blocks_receipt_confirmation(): void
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
        $url = '/api/v1/orders/'.$order.'/disputes';
        $this->postJson($url, ['reason' => 'Missing item'])->assertConflict();
        DB::table('orders')->where('id', $order)->update(['status' => 'paid']);
        $id = $this->postJson($url, ['reason' => 'Missing item'])->assertCreated()->json('data.id');
        $this->postJson($url, ['reason' => 'Duplicate'])->assertConflict();
        $this->postJson($url.'/'.$id.'/evidence', ['body' => 'Package photo reference'])->assertCreated();
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data.0.evidence');
        Sanctum::actingAs($seller);
        $this->getJson($url)->assertNotFound();
        $this->postJson($url.'/'.$id.'/evidence', ['body' => 'Other'])->assertNotFound();
        $this->postJson('/api/v1/stores/'.$store.'/deliveries', ['orderId' => $order, 'carrier' => 'Courier',
            'trackingNumber' => 'TRACK123'])->assertCreated();
        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/orders/'.$order.'/receipt-confirmation')->assertConflict();
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);
        $dismiss = '/api/v1/administration/disputes/'.$id.'/dismiss';
        $this->postJson($dismiss, ['reason' => 'Evidence reviewed'])->assertForbidden();
        DB::table('platform_user_permissions')->insert(['user_id' => $admin->id,
            'permission' => PlatformPermission::DisputesResolve->value, 'created_at' => now()]);
        $this->postJson($dismiss, ['reason' => 'Evidence reviewed'])->assertOk()->assertJsonPath('data.status', 'resolved');
        $this->postJson($dismiss, ['reason' => 'Evidence reviewed'])->assertOk();
        $this->assertDatabaseCount('order_dispute_dismissals', 1);
        $this->assertDatabaseHas('order_dispute_dismissals', ['dispute_id' => $id, 'actor_id' => $admin->id]);

    }
}
