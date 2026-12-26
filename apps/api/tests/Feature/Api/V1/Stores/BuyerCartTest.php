<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Models\InventoryItem;
use App\Models\MediaFile;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class BuyerCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_items_are_scoped_to_buyer_and_store_and_use_server_prices(): void
    {
        $owner = User::factory()->create();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store', 'publication_status' => 'published',
        ]);
        $product = Product::query()->create([
            'store_id' => $store->id, 'name' => 'Lamp', 'slug' => 'lamp', 'description' => 'Lamp', 'status' => 'published',
        ]);
        $variant = ProductVariant::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default',
            'price_minor' => 1200, 'currency' => 'NGN', 'is_default' => true, 'status' => 'active',
        ]);
        InventoryItem::query()->create([
            'store_id' => $store->id, 'product_variant_id' => $variant->id, 'quantity_on_hand' => 5, 'quantity_reserved' => 1,
        ]);
        $image = MediaFile::query()->create([
            'user_id' => $owner->id, 'store_id' => $store->id, 'purpose' => 'product_image',
            'owner_type' => 'store', 'owner_id' => $store->id, 'object_key' => 'objects/lamp',
            'visibility' => 'public', 'mime_type' => 'image/webp', 'expected_size' => 600,
            'actual_size' => 600, 'status' => 'uploaded', 'expires_at' => now()->addHour(), 'uploaded_at' => now(),
        ]);
        ProductImage::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'media_file_id' => $image->id, 'sort_order' => 0,
        ]);
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($buyer);
        $itemId = $this->postJson("/api/v1/carts/$store->id/items", ['variantId' => $variant->id, 'quantity' => 2])
            ->assertCreated()->assertJsonPath('data.items.0.price.amountMinor', 1200)->json('data.items.0.id');
        $this->postJson("/api/v1/carts/$store->id/items", ['variantId' => $variant->id, 'quantity' => 5])
            ->assertUnprocessable();
        $this->patchJson("/api/v1/carts/$store->id/items/$itemId", ['quantity' => 3])
            ->assertOk()->assertJsonPath('data.items.0.quantity', 3);
        Sanctum::actingAs($other);
        $this->getJson("/api/v1/carts/$store->id")->assertNotFound();
        $this->deleteJson("/api/v1/carts/$store->id/items/$itemId")->assertNotFound();
        Sanctum::actingAs($buyer);
        $this->deleteJson("/api/v1/carts/$store->id/items/$itemId")->assertOk()->assertJsonCount(0, 'data.items');
        $this->deleteJson("/api/v1/carts/$store->id")->assertNoContent();
        $this->getJson("/api/v1/carts/$store->id")->assertNotFound();
    }
}
