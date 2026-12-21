<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Catalogue;

use App\Interfaces\MediaStorageInterface;
use App\Models\InventoryItem;
use App\Models\MediaFile;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

final class StoreCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_carts_use_server_prices_and_reject_unavailable_quantities(): void
    {
        $owner = User::factory()->create();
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
            'store_id' => $store->id, 'product_variant_id' => $variant->id,
            'quantity_on_hand' => 5, 'quantity_reserved' => 2,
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
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->with('objects/lamp')->andReturn('https://cdn.test/lamp.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);
        $line = ['productIdentifier' => $product->id, 'quantity' => 2];

        $this->postJson('/api/v1/carts', ['lines' => [$line]])->assertOk()
            ->assertJsonPath('data.0.subtotal.amountMinor', 2400)
            ->assertJsonPath('data.0.lines.0.lineTotal.currency', 'NGN')
            ->assertJsonPath('data.0.itemCount', 2);
        $this->postJson('/api/v1/carts', ['lines' => [array_merge($line, ['quantity' => 4])]])->assertUnprocessable();
        $this->postJson('/api/v1/carts', ['lines' => [$line, $line]])->assertUnprocessable();
        $store->forceFill(['publication_status' => 'draft'])->save();
        $this->postJson('/api/v1/carts', ['lines' => [$line]])->assertUnprocessable();
    }
}
