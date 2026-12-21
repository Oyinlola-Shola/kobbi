<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\PlatformPermission;
use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_verified_purchasers_can_review_once(): void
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
        $this->getJson('/api/v1/products/'.$product.'/reviews')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/v1/products/'.$product.'/reviews', ['rating' => 5, 'body' => 'Excellent'])->assertConflict();
        DB::table('orders')->where('id', $order)->update(['status' => 'paid']);
        $review = $this->postJson('/api/v1/products/'.$product.'/reviews', ['rating' => 5, 'body' => 'Excellent'])
            ->assertCreated()->assertJsonPath('data.verifiedPurchase', true)->json('data.id');
        $this->postJson('/api/v1/products/'.$product.'/reviews', ['rating' => 4, 'body' => 'Again'])->assertConflict();
        $this->getJson('/api/v1/products/'.$product.'/reviews')->assertOk()->assertJsonPath('data.0.rating', 5);
        Sanctum::actingAs($seller);
        $this->postJson('/api/v1/products/'.$product.'/reviews', ['rating' => 5, 'body' => 'Seller'])->assertConflict();
        $admin = User::factory()->create();
        Sanctum::actingAs($admin);
        $moderation = '/api/v1/administration/reviews/'.$review;
        $decision = ['status' => 'hidden', 'reason' => 'Policy violation'];
        $this->patchJson($moderation, $decision)->assertForbidden();
        DB::table('platform_user_permissions')->insert(['user_id' => $admin->id,
            'permission' => PlatformPermission::ReviewsModerate->value, 'created_at' => now()]);
        $this->patchJson($moderation, $decision)->assertOk()->assertJsonPath('data.status', 'hidden');
        $this->getJson('/api/v1/products/'.$product.'/reviews')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('product_review_moderations', ['review_id' => $review, 'actor_id' => $admin->id]);
        $this->patchJson($moderation, ['status' => 'published', 'reason' => 'Appeal accepted'])->assertOk();
        $this->getJson('/api/v1/products/'.$product.'/reviews')->assertOk()->assertJsonCount(1, 'data');

    }
}
