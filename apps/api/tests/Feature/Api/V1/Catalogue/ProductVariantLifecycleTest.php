<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Catalogue;

use App\Enums\MediaVisibility;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\MediaStorageInterface;
use App\Models\MediaFile;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

final class ProductVariantLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_add_custom_variant_with_inventory_and_reject_conflicts(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $image = $this->createProductImage($owner, $store);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->twice()->andReturn('https://media.test/image.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);
        $productId = $this->createDraft($store, $image);
        $variantPath = '/api/v1/stores/'.$store->id.'/products/drafts/'.$productId.'/variants';

        $this->postJson($variantPath, [
            'name' => 'Large', 'sku' => 'TEE-L', 'price' => ['amountMinor' => 279900, 'currency' => 'NGN'], 'quantity' => 3,
            'compareAtPriceMinor' => 300000,
        ])->assertOk()->assertJsonPath('data.variants.1.name', 'Large')
            ->assertJsonPath('data.variants.1.price.amountMinor', 279900)
            ->assertJsonPath('data.variants.1.compareAtPriceMinor', 300000)
            ->assertJsonPath('data.variants.1.quantity', 3);
        $this->postJson($variantPath, [
            'name' => 'Invalid', 'price' => ['amountMinor' => 279900, 'currency' => 'NGN'],
            'quantity' => 1, 'compareAtPriceMinor' => 279900,
        ])->assertUnprocessable()->assertApiValidationErrors('compareAtPriceMinor');
        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $store->id, 'movement_type' => 'initial', 'quantity_change' => 3,
            'reason' => 'Initial variant quantity',
        ]);
        $this->postJson($variantPath, [
            'name' => 'Extra Large', 'sku' => 'TEE-L', 'price' => ['amountMinor' => 279900, 'currency' => 'NGN'], 'quantity' => 1,
        ])->assertUnprocessable()->assertApiValidationErrors('sku');
        $this->postJson($variantPath, [
            'name' => 'Small', 'sku' => 'TEE-S', 'price' => ['amountMinor' => 279900, 'currency' => 'USD'], 'quantity' => 3,
        ])->assertUnprocessable()->assertApiValidationErrors('price.currency');
        Sanctum::actingAs(User::factory()->create());
        $this->postJson($variantPath, [
            'name' => 'Another', 'sku' => 'TEE-X', 'price' => ['amountMinor' => 279900, 'currency' => 'NGN'], 'quantity' => 1,
        ])->assertNotFound();
        $this->assertDatabaseCount('product_variants', 2);
    }

    public function test_owner_can_update_and_archive_custom_draft_variants_without_deleting_history(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $image = $this->createProductImage($owner, $store);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->times(4)->andReturn('https://media.test/image.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);
        $productId = $this->createDraft($store, $image);
        $created = $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts/'.$productId.'/variants', [
            'name' => 'Large', 'sku' => 'TEE-L', 'price' => ['amountMinor' => 279900, 'currency' => 'NGN'], 'quantity' => 3,
        ])->assertOk()->json('data');
        $variant = $created['variants'][1];
        $variantPath = '/api/v1/stores/'.$store->id.'/products/drafts/'.$productId.'/variants/'.$variant['id'];

        $this->patchJson($variantPath, [
            'name' => 'Extra Large', 'sku' => 'TEE-XL', 'price' => ['amountMinor' => 289900, 'currency' => 'NGN'],
            'quantity' => 5, 'quantityChangeReason' => 'Counted additional stock',
        ])->assertOk()->assertJsonPath('data.variants.1.name', 'Extra Large')
            ->assertJsonPath('data.variants.1.quantity', 5);
        $this->deleteJson('/api/v1/stores/'.$store->id.'/products/drafts/'.$productId.'/variants/'.$created['variants'][0]['id'])
            ->assertUnprocessable()->assertApiValidationErrors('variantId');
        $this->deleteJson($variantPath)->assertOk()->assertJsonPath('data.variants.1.status', 'archived');

        $this->assertDatabaseHas('product_variants', ['id' => $variant['id'], 'status' => 'archived', 'sku' => 'TEE-XL']);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant['id'], 'quantity_on_hand' => 5]);
        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $store->id, 'movement_type' => 'adjustment', 'quantity_change' => 2,
            'reason' => 'Counted additional stock',
        ]);
    }

    public function test_owner_can_replace_draft_images_with_verified_store_images(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $originalImage = $this->createProductImage($owner, $store);
        $replacementImage = $this->createProductImage($owner, $store);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->times(2)->andReturn('https://media.test/image.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);
        $productId = $this->createDraft($store, $originalImage);

        $this->patchJson('/api/v1/stores/'.$store->id.'/products/drafts/'.$productId, [
            'name' => 'Test product', 'description' => 'A product draft',
            'price' => ['amountMinor' => 259900, 'currency' => 'NGN'], 'quantity' => 7,
            'photoMediaFileIds' => [$replacementImage->id],
        ])->assertOk()->assertJsonPath('data.photoUrls.0', 'https://media.test/image.webp');
        $this->assertDatabaseMissing('product_images', ['product_id' => $productId, 'media_file_id' => $originalImage->id]);
        $this->assertDatabaseHas('product_images', ['product_id' => $productId, 'media_file_id' => $replacementImage->id, 'sort_order' => 0]);
    }

    public function test_default_variant_currency_cannot_diverge_from_active_sibling_variants(): void
    {
        $owner = User::factory()->create();
        $store = $this->createStore($owner);
        $image = $this->createProductImage($owner, $store);
        Sanctum::actingAs($owner);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->twice()->andReturn('https://media.test/image.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);
        $productId = $this->createDraft($store, $image);
        $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts/'.$productId.'/variants', [
            'name' => 'Large', 'sku' => 'CURRENCY-L', 'price' => ['amountMinor' => 279900, 'currency' => 'NGN'],
            'quantity' => 3,
        ])->assertOk();
        $defaultVariant = ProductVariant::query()->where('product_id', $productId)->where('is_default', true)->firstOrFail();

        $this->patchJson('/api/v1/stores/'.$store->id.'/products/drafts/'.$productId, [
            'name' => 'Test product', 'description' => 'A product draft',
            'price' => ['amountMinor' => 259900, 'currency' => 'USD'], 'quantity' => 7,
        ])->assertUnprocessable()->assertApiValidationErrors('price.currency');

        $this->assertDatabaseHas('product_variants', ['id' => $defaultVariant->id, 'currency' => 'NGN']);
    }

    private function createDraft(Store $store, MediaFile $image): string
    {
        return $this->postJson('/api/v1/stores/'.$store->id.'/products/drafts', [
            'name' => 'Test product', 'description' => 'A product draft',
            'price' => ['amountMinor' => 259900, 'currency' => 'NGN'],
            'quantity' => 7, 'photoMediaFileIds' => [$image->id],
        ])->assertCreated()->json('data.id');
    }

    private function createStore(User $owner): Store
    {
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Variant Store', 'slug' => 'store-'.str()->uuid(), 'publication_status' => 'draft']);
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
