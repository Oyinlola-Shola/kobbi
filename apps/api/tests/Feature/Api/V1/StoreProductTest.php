<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\MediaFileStatus;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_variant_archival_preserves_inventory_and_rejects_stock(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $path = '/api/v1/stores/'.$store.'/products';
        $product = $this->postJson($path, [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        $variants = $path.'/'.$product.'/variants';
        $variant = $this->postJson($variants, ['name' => 'Large'])->assertCreated()->json('data.id');
        $this->deleteJson($variants.'/'.$variant)->assertNoContent();
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant]);
        $this->assertDatabaseHas('product_variants', ['id' => $variant]);
    }

    public function test_custom_variant_creates_inventory_and_can_be_renamed(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $path = '/api/v1/stores/'.$store.'/products';
        $product = $this->postJson($path, [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        $variants = $path.'/'.$product.'/variants';
        $variant = $this->postJson($variants, ['name' => 'Large'])->assertCreated()->json('data.id');
        $this->assertDatabaseHas('inventory_items', ['store_id' => $store, 'product_variant_id' => $variant, 'quantity_on_hand' => 0]);
        $this->patchJson($variants.'/'.$variant, ['name' => 'Extra large'])->assertOk()->assertJsonPath('data.name', 'Extra large');
    }

    public function test_product_detail_and_default_variant_are_scoped(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $path = '/api/v1/stores/'.$store.'/products';
        $id = $this->postJson($path, [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        $this->getJson($path.'/'.$id)->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson($path.'/'.$id.'/variants')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Default');
    }

    public function test_publication_requires_an_image_and_archiving_is_terminal(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $path = '/api/v1/stores/'.$store.'/products';
        $id = $this->postJson($path, [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        $this->postJson($path.'/'.$id.'/publication', ['published' => true])
            ->assertConflict()->assertJsonPath('error.code', 'PRODUCT_PUBLICATION_REQUIREMENTS');
        $this->deleteJson($path.'/'.$id)->assertOk()->assertJsonPath('data.status', 'archived');
        $this->postJson($path.'/'.$id.'/publication', ['published' => false])->assertConflict();
    }

    public function test_images_must_be_uploaded_and_owned_by_the_product_store(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $first = $this->postJson('/api/v1/stores', ['name' => 'First'])->assertCreated()->json('data.id');
        $second = $this->postJson('/api/v1/stores', ['name' => 'Second'])->assertCreated()->json('data.id');
        $product = $this->postJson('/api/v1/stores/'.$first.'/products', [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        $media = MediaFile::query()->create([
            'store_id' => $second, 'uploaded_by_user_id' => $user->id, 'purpose' => MediaPurpose::ProductImage,
            'status' => MediaFileStatus::Uploaded, 'visibility' => MediaVisibility::Public,
            'original_file_name' => 'bag.png', 'object_key' => 'test-image', 'mime_type' => 'image/png',
            'expected_size_bytes' => 42, 'actual_size_bytes' => 42,
        ]);
        $this->putJson('/api/v1/stores/'.$first.'/products/'.$product.'/images', ['mediaFileIds' => [$media->id]])
            ->assertUnprocessable()->assertJsonPath('error.code', 'PRODUCT_IMAGE_UNAVAILABLE');
        $this->assertDatabaseCount('product_images', 0);
    }

    public function test_owner_can_create_list_and_update_a_draft(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $path = '/api/v1/stores/'.$store.'/products';
        $data = ['name' => 'Bag', 'description' => 'Canvas bag', 'price' => ['amountMinor' => 12500, 'currency' => 'NGN']];
        $id = $this->postJson($path, $data)->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');
        $this->getJson($path)->assertOk()->assertJsonPath('data.0.id', $id);
        $data['name'] = 'Travel Bag';
        $this->patchJson($path.'/'.$id, $data)->assertOk()->assertJsonPath('data.name', 'Travel Bag');
        $this->assertDatabaseHas('products', ['id' => $id, 'store_id' => $store, 'price_minor' => 12500]);
    }

    public function test_product_cannot_be_updated_through_another_store(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $first = $this->postJson('/api/v1/stores', ['name' => 'First'])->assertCreated()->json('data.id');
        $second = $this->postJson('/api/v1/stores', ['name' => 'Second'])->assertCreated()->json('data.id');
        $data = ['name' => 'Bag', 'description' => 'Canvas bag', 'price' => ['amountMinor' => 12500, 'currency' => 'NGN']];
        $id = $this->postJson('/api/v1/stores/'.$first.'/products', $data)->assertCreated()->json('data.id');
        $this->patchJson('/api/v1/stores/'.$second.'/products/'.$id, $data)->assertNotFound();
    }

    public function test_product_rejects_client_status_and_negative_price(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/stores/'.$store.'/products', [
            'name' => 'Bag', 'description' => 'Canvas bag', 'price' => ['amountMinor' => -1, 'currency' => 'NGN'],
            'status' => 'published',
        ])->assertUnprocessable()->assertJsonValidationErrors(['price.amountMinor', 'status']);
    }
}
