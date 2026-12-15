<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Catalogue;

use App\Enums\MediaVisibility;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\MediaStorageInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\MediaFile;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductSlugRedirect;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

final class ProductDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_owner_can_create_a_draft_with_minor_unit_price_stock_and_verified_images(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $image = $this->createProductImage($owner, $store);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->once()->with($image->object_key)->andReturn('https://media.test/image.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $response = $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts', $this->draftPayload($image->id))
            ->assertCreated()->assertJsonPath('data.price.amountMinor', 259900)
            ->assertJsonPath('data.price.currency', 'NGN')->assertJsonPath('data.quantity', 7)
            ->assertJsonPath('data.photoUrls.0', 'https://media.test/image.webp');
        $product = Product::query()->findOrFail($response->json('data.id'));
        $variant = ProductVariant::query()->where('product_id', $product->id)->firstOrFail();

        $this->assertSame('draft', $product->status->value);
        $this->assertSame(259900, $variant->price_minor);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_on_hand' => 7]);
        $this->assertDatabaseHas('stock_movements', ['store_id' => $store->id, 'quantity_change' => 7, 'movement_type' => 'initial']);
    }

    public function test_store_cannot_attach_another_stores_product_image(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $otherStore = $this->createStore(User::factory()->create());
        $image = $this->createProductImage($owner, $otherStore);
        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts', $this->draftPayload($image->id))
            ->assertUnprocessable()->assertJsonValidationErrors('photoMediaFileIds');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_active_taxonomy_is_readable_and_product_attributes_are_store_scoped(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $image = $this->createProductImage($owner, $store);
        $category = Category::query()->create(['name' => 'Home', 'slug' => 'home', 'is_active' => true]);
        $brand = Brand::query()->create(['name' => 'Kobbi Home', 'slug' => 'kobbi-home', 'is_active' => true]);
        $attribute = ProductAttribute::query()->create(['name' => 'Material', 'key' => 'material']);
        $this->getJson('/api/v1/catalogue/categories')->assertOk()->assertJsonPath('data.0.id', $category->id);
        $this->getJson('/api/v1/catalogue/brands')->assertOk()->assertJsonPath('data.0.id', $brand->id);
        $this->getJson('/api/v1/catalogue/attributes')->assertOk()->assertJsonPath('data.0.key', 'material');
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->once()->with($image->object_key)->andReturn('https://media.test/image.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $response = $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts', [
            ...$this->draftPayload($image->id), 'categoryId' => $category->id, 'brandId' => $brand->id,
            'attributes' => [['attributeId' => $attribute->id, 'value' => 'Cotton']],
        ])->assertCreated()->assertJsonPath('data.attributes.0.key', 'material')
            ->assertJsonPath('data.attributes.0.value', 'Cotton');
        $this->assertDatabaseHas('product_attribute_values', [
            'store_id' => $store->id, 'product_id' => $response->json('data.id'),
            'attribute_id' => $attribute->id, 'value' => 'Cotton',
        ]);
    }

    public function test_draft_updates_can_change_and_clear_category_and_brand_with_active_references_only(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $image = $this->createProductImage($owner, $store);
        $category = Category::query()->create(['name' => 'Original category', 'slug' => 'original-category', 'is_active' => true]);
        $brand = Brand::query()->create(['name' => 'Original brand', 'slug' => 'original-brand', 'is_active' => true]);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->times(3)->andReturn('https://media.test/image.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);
        $payload = [...$this->draftPayload($image->id), 'categoryId' => $category->id, 'brandId' => $brand->id];
        $productId = $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts', $payload)->assertCreated()->json('data.id');
        $nextCategory = Category::query()->create(['name' => 'New category', 'slug' => 'new-category', 'is_active' => true]);
        $nextBrand = Brand::query()->create(['name' => 'New brand', 'slug' => 'new-brand', 'is_active' => true]);
        $path = '/api/v1/stores/'.$store->id.'/products/drafts/'.$productId;

        $this->patchJson($path, [
            'name' => 'Test product', 'description' => 'A product draft',
            'price' => ['amountMinor' => 259900, 'currency' => 'NGN'], 'quantity' => 7,
            'categoryId' => $nextCategory->id, 'brandId' => $nextBrand->id,
        ])->assertOk()->assertJsonPath('data.categoryId', $nextCategory->id)->assertJsonPath('data.brandId', $nextBrand->id);
        $this->patchJson($path, [
            'name' => 'Test product', 'description' => 'A product draft',
            'price' => ['amountMinor' => 259900, 'currency' => 'NGN'], 'quantity' => 7,
            'categoryId' => null, 'brandId' => null,
        ])->assertOk()->assertJsonPath('data.categoryId', null)->assertJsonPath('data.brandId', null);
    }

    public function test_product_slug_collisions_get_suffixes_and_renames_preserve_redirects(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $firstImage = $this->createProductImage($owner, $store);
        $secondImage = $this->createProductImage($owner, $store);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->times(3)->andReturn('https://media.test/product.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);
        $first = $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts', $this->draftPayload($firstImage->id))
            ->assertCreated()->json('data');
        $second = $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts', $this->draftPayload($secondImage->id))
            ->assertCreated()->json('data');
        $this->assertSame('test-product', $first['slug']);
        $this->assertSame('test-product-2', $second['slug']);

        $renamed = $this->patchJson('/api/v1/stores/'.$store->id.'/products/drafts/'.$first['id'], [
            'name' => 'Renamed product', 'description' => 'Updated details',
            'price' => ['amountMinor' => 300000, 'currency' => 'NGN'],
            'quantity' => 9, 'quantityChangeReason' => 'Received new stock',
        ])->assertOk()->json('data');

        $this->assertSame('renamed-product', $renamed['slug']);
        $this->assertDatabaseHas('product_slug_redirects', [
            'store_id' => $store->id, 'product_id' => $first['id'],
            'old_slug' => 'test-product', 'new_slug' => 'renamed-product',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $store->id, 'movement_type' => 'adjustment',
            'quantity_change' => 2, 'reason' => 'Received new stock',
        ]);
        $this->assertSame(3, StockMovement::query()->count());
        $this->assertSame(1, InventoryItem::query()->where('quantity_on_hand', 9)->count());
        $this->assertSame(1, ProductSlugRedirect::query()->count());
    }

    public function test_non_owner_cannot_read_or_create_store_drafts(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $image = $this->createProductImage($owner, $store);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/stores/'.$store->id.'/products/drafts')->assertNotFound();
        $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts', $this->draftPayload($image->id))->assertNotFound();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_owner_can_publish_unpublish_and_archive_without_deleting_product_rows(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $image = $this->createProductImage($owner, $store);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->times(4)->andReturn('https://media.test/product.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);
        $productId = $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts', $this->draftPayload($image->id))
            ->assertCreated()->json('data.id');
        $variantId = ProductVariant::query()->where('product_id', $productId)->value('id');
        $basePath = '/api/v1/stores/'.$store->id.'/products/'.$productId;

        $this->postJson($basePath.'/publish')->assertOk()->assertJsonPath('data.status', 'published');
        $this->postJson($basePath.'/unpublish')->assertOk()->assertJsonPath('data.status', 'draft');
        $this->deleteJson($basePath)->assertOk()->assertJsonPath('data.status', 'archived');
        $this->assertDatabaseHas('products', ['id' => $productId, 'status' => 'archived']);
        $this->assertDatabaseHas('product_variants', ['id' => $variantId, 'product_id' => $productId]);
    }

    public function test_another_user_cannot_publish_a_store_product(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $product = Product::query()->create([
            'store_id' => $store->id, 'name' => 'Private draft', 'slug' => 'private-draft',
            'description' => 'Draft', 'status' => 'draft',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/stores/'.$store->id.'/products/'.$product->id.'/publish')->assertNotFound();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'draft']);
    }

    private function draftPayload(string $mediaFileId): array
    {
        return [
            'name' => 'Test product', 'description' => 'A product draft',
            'price' => ['amountMinor' => 259900, 'currency' => 'NGN'],
            'quantity' => 7, 'photoMediaFileIds' => [$mediaFileId],
        ];
    }

    private function createStore(User $owner): Store
    {
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store '.$owner->id, 'slug' => 'store-'.str()->uuid(), 'publication_status' => 'draft']);
        StoreMember::query()->create([
            'store_id' => $store->id, 'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active,
        ]);
        return $store;
    }

    private function createProductImage(User $owner, Store $store): MediaFile
    {
        return MediaFile::query()->create([
            'user_id' => $owner->id, 'store_id' => $store->id, 'purpose' => 'product_image',
            'owner_type' => 'store', 'owner_id' => $store->id,
            'object_key' => 'stores/'.$store->id.'/product_image/'.fake()->uuid(),
            'visibility' => MediaVisibility::Public, 'mime_type' => 'image/webp',
            'expected_size' => 2048, 'actual_size' => 2048, 'status' => 'uploaded',
            'expires_at' => now()->addMinutes(10), 'uploaded_at' => now(),
        ]);
    }
}
