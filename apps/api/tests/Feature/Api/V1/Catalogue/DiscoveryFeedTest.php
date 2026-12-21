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
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

final class DiscoveryFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_uses_authenticated_follows_and_only_opted_in_searches(): void
    {
        $owner = User::factory()->create();
        $first = $this->createProduct($owner, 'first', 'Lamp');
        $second = $this->createProduct($owner, 'second', 'Chair');
        $buyer = User::factory()->create();
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->andReturn('https://cdn.test/image.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);
        Sanctum::actingAs($buyer);

        $this->putJson('/api/v1/discovery/follows/first')->assertNoContent();
        $this->postJson('/api/v1/discovery/search-activity', ['query' => 'chair'])->assertNoContent();
        $this->assertDatabaseCount('discovery_search_activities', 0);
        $this->putJson('/api/v1/discovery/personalization', ['searchOptIn' => true])->assertNoContent();
        $this->postJson('/api/v1/discovery/search-activity', ['query' => 'chair'])->assertNoContent();

        $page = $this->getJson('/api/v1/discovery/feed?per_page=1')->assertOk()
            ->assertJsonPath('data.products.0.id', $first->id);
        $cursor = $page->json('data.nextCursor');
        $this->assertNotNull($cursor);
        $this->getJson('/api/v1/discovery/feed?'.http_build_query(['per_page' => 1, 'cursor' => $cursor]))
            ->assertOk()->assertJsonPath('data.products.0.id', $second->id);
        $this->putJson('/api/v1/discovery/personalization', ['searchOptIn' => false])->assertNoContent();
        $this->assertDatabaseCount('discovery_search_activities', 0);
        $this->deleteJson('/api/v1/discovery/follows/first')->assertNoContent();
        $this->assertDatabaseCount('discovery_store_follows', 0);
    }

    private function createProduct(User $owner, string $slug, string $name): Product
    {
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => $slug, 'slug' => $slug, 'publication_status' => 'published',
        ]);
        $product = Product::query()->create([
            'store_id' => $store->id, 'name' => $name, 'slug' => $slug, 'description' => $name, 'status' => 'published',
        ]);
        $variant = ProductVariant::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default',
            'price_minor' => 1200, 'currency' => 'NGN', 'is_default' => true, 'status' => 'active',
        ]);
        InventoryItem::query()->create([
            'store_id' => $store->id, 'product_variant_id' => $variant->id, 'quantity_on_hand' => 5, 'quantity_reserved' => 0,
        ]);
        $image = MediaFile::query()->create([
            'user_id' => $owner->id, 'store_id' => $store->id, 'purpose' => 'product_image',
            'owner_type' => 'store', 'owner_id' => $store->id, 'object_key' => 'objects/'.$slug,
            'visibility' => 'public', 'mime_type' => 'image/webp', 'expected_size' => 600,
            'actual_size' => 600, 'status' => 'uploaded', 'expires_at' => now()->addHour(), 'uploaded_at' => now(),
        ]);
        ProductImage::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'media_file_id' => $image->id, 'sort_order' => 0,
        ]);

        return $product;
    }
}
