<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Catalogue;

use App\Enums\MediaVisibility;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\MediaStorageInterface;
use App\Models\MediaFile;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\InventoryItem;
use App\Models\ProductImage;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

final class ProductPublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_cannot_publish_when_a_linked_image_is_no_longer_public(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Publication store', 'slug' => 'store-'.str()->uuid(), 'publication_status' => 'draft',
        ]);
        StoreMember::query()->create([
            'store_id' => $store->id, 'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active,
        ]);
        $product = Product::query()->create([
            'store_id' => $store->id, 'name' => 'Publication product', 'slug' => 'publication-product',
            'description' => 'A product for publication validation', 'status' => 'draft',
        ]);
        $variant = ProductVariant::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default',
            'price_minor' => 1200, 'currency' => 'NGN', 'is_default' => true, 'status' => 'active',
        ]);
        InventoryItem::query()->create([
            'store_id' => $store->id, 'product_variant_id' => $variant->id,
            'quantity_on_hand' => 5, 'quantity_reserved' => 0,
        ]);
        $image = MediaFile::query()->create([
            'user_id' => $owner->id, 'store_id' => $store->id, 'purpose' => 'product_image',
            'owner_type' => 'store', 'owner_id' => $store->id, 'object_key' => 'publication/'.$store->id.'/image',
            'visibility' => MediaVisibility::Public, 'mime_type' => 'image/webp',
            'expected_size' => 500, 'actual_size' => 500, 'status' => 'uploaded',
            'expires_at' => now()->addHour(), 'uploaded_at' => now(),
        ]);
        ProductImage::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'media_file_id' => $image->id, 'sort_order' => 0,
        ]);
        $image->forceFill(['visibility' => MediaVisibility::Private])->save();
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldNotReceive('getPublicMediaUrl');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->postJson('/api/v1/stores/'.$store->id.'/products/'.$product->id.'/publish')
            ->assertUnprocessable()->assertJsonValidationErrors('images');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'draft']);
    }

    public function test_product_cannot_publish_with_active_variants_in_different_currencies(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Mixed currency store', 'slug' => 'store-'.str()->uuid(), 'publication_status' => 'draft',
        ]);
        StoreMember::query()->create([
            'store_id' => $store->id, 'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active,
        ]);
        $product = Product::query()->create([
            'store_id' => $store->id, 'name' => 'Mixed currency product', 'slug' => 'mixed-currency-product',
            'description' => 'A product with inconsistent variant currencies', 'status' => 'draft',
        ]);
        foreach ([['Default', 'NGN', true], ['Alternative', 'USD', false]] as [$name, $currency, $isDefault]) {
            $variant = ProductVariant::query()->create([
                'store_id' => $store->id, 'product_id' => $product->id, 'name' => $name,
                'price_minor' => 1200, 'currency' => $currency, 'is_default' => $isDefault, 'status' => 'active',
            ]);
            InventoryItem::query()->create([
                'store_id' => $store->id, 'product_variant_id' => $variant->id,
                'quantity_on_hand' => 5, 'quantity_reserved' => 0,
            ]);
        }
        $image = MediaFile::query()->create([
            'user_id' => $owner->id, 'store_id' => $store->id, 'purpose' => 'product_image',
            'owner_type' => 'store', 'owner_id' => $store->id, 'object_key' => 'publication/'.$store->id.'/mixed.webp',
            'visibility' => MediaVisibility::Public, 'mime_type' => 'image/webp',
            'expected_size' => 500, 'actual_size' => 500, 'status' => 'uploaded',
            'expires_at' => now()->addHour(), 'uploaded_at' => now(),
        ]);
        ProductImage::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'media_file_id' => $image->id, 'sort_order' => 0,
        ]);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldNotReceive('getPublicMediaUrl');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->postJson('/api/v1/stores/'.$store->id.'/products/'.$product->id.'/publish')
            ->assertUnprocessable()->assertJsonValidationErrors('variants');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'draft']);
    }
}
