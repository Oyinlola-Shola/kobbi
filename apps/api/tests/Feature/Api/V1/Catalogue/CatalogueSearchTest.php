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
use App\Enums\PlatformRole;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

final class CatalogueSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_and_comparison_only_return_eligible_products(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Public Store', 'slug' => 'public-store',
            'publication_status' => 'published',
        ]);
        $first = $this->createProductWithImage($store, 'lamp-one', 'public');
        $second = $this->createProductWithImage($store, 'lamp-two', 'public');
        $private = $this->createProductWithImage($store, 'lamp-private', 'private');
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->andReturnUsing(fn ($key) => 'https://cdn.test/'.$key);
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->getJson('/api/v1/search/results?q=lamp&store=public-store&perPage=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/products/compare?'.http_build_query(['productIds' => [$first->id, $second->id]]))
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.product.id', $first->id)
            ->assertJsonPath('data.0.variants.0.price.amountMinor', 1200);
        $this->getJson('/api/v1/products/compare?'.http_build_query(['productIds' => [$first->id, $private->id]]))
            ->assertNotFound();
    }

    public function test_search_and_comparison_validate_inputs(): void
    {
        $this->getJson('/api/v1/search/results?q=x&perPage=1000')->assertUnprocessable();
        $this->getJson('/api/v1/products/compare?productIds[]=invalid')->assertUnprocessable();
    }

    public function test_product_questions_require_a_buyer_and_answers_require_store_permission(): void
    {
        $owner = User::factory()->create();
        $buyer = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store', 'publication_status' => 'published',
        ]);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => 'owner', 'status' => 'active']);
        $product = $this->createProductWithImage($store, 'lamp', 'public');
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->postJson("/api/v1/products/$product->id/questions", ['question' => 'What is the size?'])->assertUnauthorized();
        Sanctum::actingAs($buyer);
        $questionId = $this->postJson("/api/v1/products/$product->id/questions", ['question' => 'What is the size?'])
            ->assertCreated()->json('data.id');
        $this->getJson("/api/v1/products/$product->id/questions")->assertOk()->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/administration/product-questions/$questionId/moderation",
            ['status' => 'approved', 'reason' => 'Valid product question'])->assertForbidden();
        $moderator = User::factory()->create();
        $moderator->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        Sanctum::actingAs($moderator);
        $this->postJson("/api/v1/administration/product-questions/$questionId/moderation",
            ['status' => 'approved', 'reason' => 'Valid product question'])->assertOk();
        Sanctum::actingAs($buyer);
        $this->postJson("/api/v1/products/$product->id/questions/$questionId/answers",
            ['answer' => 'Twenty centimetres.'])->assertNotFound();
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/products/$product->id/questions/$questionId/answers",
            ['answer' => 'Twenty centimetres.'])->assertOk();
        $this->getJson("/api/v1/products/$product->id/questions")
            ->assertOk()->assertJsonPath('data.0.answer', 'Twenty centimetres.');
    }

    private function createProductWithImage(Store $store, string $slug, string $visibility): Product
    {
        $product = Product::query()->create([
            'store_id' => $store->id, 'name' => $slug, 'slug' => $slug,
            'description' => 'Public catalogue test', 'status' => 'published',
        ]);
        $variant = ProductVariant::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default',
            'price_minor' => 1200, 'currency' => 'NGN', 'is_default' => true, 'status' => 'active',
        ]);
        InventoryItem::query()->create([
            'store_id' => $store->id, 'product_variant_id' => $variant->id,
            'quantity_on_hand' => 8, 'quantity_reserved' => 3,
        ]);
        $image = MediaFile::query()->create([
            'user_id' => $store->owner_user_id, 'store_id' => $store->id, 'purpose' => 'product_image',
            'owner_type' => 'store', 'owner_id' => $store->id, 'object_key' => 'objects/'.$slug,
            'visibility' => $visibility, 'mime_type' => 'image/webp', 'expected_size' => 600,
            'actual_size' => 600, 'status' => 'uploaded', 'expires_at' => now()->addHour(), 'uploaded_at' => now(),
        ]);
        ProductImage::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'media_file_id' => $image->id, 'sort_order' => 0,
        ]);
        return $product;
    }
}
