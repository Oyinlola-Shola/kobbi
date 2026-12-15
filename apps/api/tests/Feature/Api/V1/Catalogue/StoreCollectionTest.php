<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Catalogue;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_owner_can_create_and_reorder_collection_products(): void
    {
        [$owner, $store] = $this->createStore();
        $first = $this->createProduct($store, 'First product');
        $second = $this->createProduct($store, 'Second product');
        Sanctum::actingAs($owner);

        $collection = $this->postJson('/api/v1/stores/'.$store->id.'/collections', [
            'name' => 'Summer picks', 'productIds' => [$first->id, $second->id],
        ])->assertCreated()->assertJsonPath('data.slug', 'summer-picks')
            ->assertJsonPath('data.products.0.id', $first->id)
            ->assertJsonPath('data.products.1.id', $second->id)->json('data');

        $this->patchJson('/api/v1/stores/'.$store->id.'/collections/'.$collection['id'], [
            'name' => 'New season', 'description' => 'Curated products', 'productIds' => [$second->id, $first->id],
        ])->assertOk()->assertJsonPath('data.slug', 'new-season')
            ->assertJsonPath('data.products.0.id', $second->id)
            ->assertJsonPath('data.products.1.id', $first->id);
        $this->assertDatabaseHas('collection_products', [
            'store_id' => $store->id, 'collection_id' => $collection['id'], 'product_id' => $second->id, 'sort_order' => 0,
        ]);
    }

    public function test_collection_rejects_archived_and_cross_store_products(): void
    {
        [$owner, $store] = $this->createStore();
        [, $otherStore] = $this->createStore();
        $otherProduct = $this->createProduct($otherStore, 'Other product');
        $archivedProduct = $this->createProduct($store, 'Archived product', 'archived');
        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/stores/'.$store->id.'/collections', [
            'name' => 'Invalid collection', 'productIds' => [$otherProduct->id],
        ])->assertUnprocessable()->assertJsonValidationErrors('productIds');
        $this->postJson('/api/v1/stores/'.$store->id.'/collections', [
            'name' => 'Invalid collection', 'productIds' => [$archivedProduct->id],
        ])->assertUnprocessable()->assertJsonValidationErrors('productIds');
        $this->assertDatabaseCount('collections', 0);
    }

    public function test_owner_can_publish_a_collection_only_when_every_product_is_published(): void
    {
        [$owner, $store] = $this->createStore();
        $draftProduct = $this->createProduct($store, 'Draft product');
        $publishedProduct = $this->createProduct($store, 'Published product', 'published');
        Sanctum::actingAs($owner);
        $draftCollectionId = $this->postJson('/api/v1/stores/'.$store->id.'/collections', [
            'name' => 'Draft picks', 'productIds' => [$draftProduct->id],
        ])->assertCreated()->json('data.id');
        $publishedCollectionId = $this->postJson('/api/v1/stores/'.$store->id.'/collections', [
            'name' => 'Published picks', 'productIds' => [$publishedProduct->id],
        ])->assertCreated()->json('data.id');

        $this->postJson('/api/v1/stores/'.$store->id.'/collections/'.$draftCollectionId.'/publish')
            ->assertUnprocessable()->assertJsonValidationErrors('products');
        $this->postJson('/api/v1/stores/'.$store->id.'/collections/'.$publishedCollectionId.'/publish')
            ->assertOk()->assertJsonPath('data.status', 'published');
        $this->postJson('/api/v1/stores/'.$store->id.'/collections/'.$publishedCollectionId.'/unpublish')
            ->assertOk()->assertJsonPath('data.status', 'draft');
    }

    public function test_non_owner_cannot_list_or_update_store_collections(): void
    {
        [$owner, $store] = $this->createStore();
        $product = $this->createProduct($store, 'Store product');
        Sanctum::actingAs($owner);
        $collectionId = $this->postJson('/api/v1/stores/'.$store->id.'/collections', [
            'name' => 'Owner collection', 'productIds' => [$product->id],
        ])->assertCreated()->json('data.id');
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/stores/'.$store->id.'/collections')->assertNotFound();
        $this->patchJson('/api/v1/stores/'.$store->id.'/collections/'.$collectionId, [
            'name' => 'Hijacked', 'productIds' => [$product->id],
        ])->assertNotFound();
    }

    private function createStore(): array
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Collection Store', 'slug' => 'store-'.str()->uuid(), 'publication_status' => 'draft']);
        StoreMember::query()->create([
            'store_id' => $store->id, 'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active,
        ]);
        return [$owner, $store];
    }

    private function createProduct(Store $store, string $name, string $status = 'draft'): Product
    {
        return Product::query()->create([
            'store_id' => $store->id, 'name' => $name, 'slug' => fake()->unique()->slug(),
            'description' => $name, 'status' => $status,
        ]);
    }
}
