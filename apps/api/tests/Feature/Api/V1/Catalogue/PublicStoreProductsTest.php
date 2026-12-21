<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Catalogue;

use App\Interfaces\MediaStorageInterface;
use App\Models\InventoryItem;
use App\Models\Collection;
use App\Models\Category;
use App\Models\CollectionProduct;
use App\Models\MediaFile;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

final class PublicStoreProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_listing_requires_eligible_store_and_hides_private_media_and_inventory(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Public Store', 'slug' => 'public-store',
            'publication_status' => 'published',
        ]);
        $product = $this->createProductWithImage($store, 'public-product', 'public');
        $this->createProductWithImage($store, 'private-product', 'private');
        $collection = Collection::query()->create([
            'store_id' => $store->id, 'name' => 'Staff picks', 'slug' => 'staff-picks', 'status' => 'published',
        ]);
        CollectionProduct::query()->create([
            'store_id' => $store->id, 'collection_id' => $collection->id,
            'product_id' => $product->id, 'sort_order' => 0,
        ]);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->once()->with('objects/public-product')
            ->andReturn('https://cdn.test/public-product.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->getJson('/api/v1/stores/public-store/products?sort=featured&in_stock=1&collection=staff-picks')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.categorySlug', null)
            ->assertJsonPath('data.0.imageUrl', 'https://cdn.test/public-product.webp')
            ->assertJsonPath('data.0.isInStock', true)
            ->assertJsonMissingPath('data.0.quantity')
            ->assertJsonMissingPath('data.0.variants');

        $store->forceFill(['publication_status' => 'draft'])->save();
        $this->getJson('/api/v1/stores/public-store/products')->assertNotFound();
    }

    public function test_catalog_index_includes_all_and_only_public_eligible_slugs(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Public Store', 'slug' => 'public-store',
            'publication_status' => 'published',
        ]);
        $draftStore = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Draft Store', 'slug' => 'draft-store',
            'publication_status' => 'draft',
        ]);
        $this->createProductWithImage($store, 'first-product', 'public');
        $this->createProductWithImage($store, 'second-product', 'public');
        $this->createProductWithImage($store, 'private-image', 'private');
        $this->createProductWithImage($draftStore, 'draft-store-product', 'public');
        Category::query()->create(['name' => 'Active', 'slug' => 'active', 'is_active' => true]);
        Category::query()->create(['name' => 'Inactive', 'slug' => 'inactive', 'is_active' => false]);

        $this->getJson('/api/v1/discovery/index')->assertOk()->assertExactJson(['data' => [
            'storeSlugs' => ['public-store'],
            'products' => [
                ['storeSlug' => 'public-store', 'productSlug' => 'first-product'],
                ['storeSlug' => 'public-store', 'productSlug' => 'second-product'],
            ],
            'categorySlugs' => ['active'],
        ]]);
    }

    public function test_search_suggestions_respect_public_visibility_and_store_scope(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Lamp Store', 'slug' => 'lamp-store',
            'publication_status' => 'published',
        ]);
        $this->createProductWithImage($store, 'lamp-public', 'public');
        $this->createProductWithImage($store, 'lamp-private', 'private');
        Category::query()->create(['name' => 'Lamps', 'slug' => 'lamps', 'is_active' => true]);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->with('objects/lamp-public')->andReturn('https://cdn.test/lamp.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->getJson('/api/v1/search/suggestions?q=lamp')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonFragment(['kind' => 'category', 'href' => '/categories/lamps'])
            ->assertJsonFragment(['kind' => 'store', 'href' => '/stores/lamp-store'])
            ->assertJsonFragment(['kind' => 'product', 'href' => '/lamp-store/lamp-public'])
            ->assertJsonMissing(['label' => 'lamp-private']);
        $this->getJson('/api/v1/search/suggestions?q=lamp&store=lamp-store')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.kind', 'product');
        $this->getJson('/api/v1/search/suggestions?q=lamp&store=unknown')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_deals_include_only_public_products_with_discounted_variants(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Public Store', 'slug' => 'public-store',
            'publication_status' => 'published',
        ]);
        $deal = $this->createProductWithImage($store, 'discounted', 'public');
        $this->createProductWithImage($store, 'regular', 'public');
        $private = $this->createProductWithImage($store, 'private', 'private');
        ProductVariant::query()->whereIn('product_id', [$deal->id, $private->id])->update(['compare_at_price_minor' => 1800]);
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->with('objects/discounted')->andReturn('https://cdn.test/deal.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->getJson('/api/v1/discovery/deals')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $deal->id)->assertJsonPath('data.0.price.amountMinor', 1200)
            ->assertJsonPath('data.0.compareAtPrice.amountMinor', 1800);
        $this->getJson('/api/v1/stores/public-store/products?on_sale=1')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $deal->id);
    }

    public function test_category_page_includes_active_children_and_eligible_recent_products(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Public Store', 'slug' => 'public-store',
            'publication_status' => 'published',
        ]);
        $parent = Category::query()->create(['name' => 'Home', 'slug' => 'home', 'is_active' => true]);
        $child = Category::query()->create(['parent_id' => $parent->id, 'name' => 'Lighting', 'slug' => 'lighting', 'is_active' => true]);
        Category::query()->create(['name' => 'Hidden', 'slug' => 'hidden', 'is_active' => false]);
        $product = $this->createProductWithImage($store, 'lamp', 'public');
        $product->forceFill(['category_id' => $child->id, 'published_at' => now()])->save();
        $private = $this->createProductWithImage($store, 'private-lamp', 'private');
        $private->forceFill(['category_id' => $child->id, 'published_at' => now()])->save();
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->with('objects/lamp')->andReturn('https://cdn.test/lamp.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->getJson('/api/v1/discovery/categories/home')->assertOk()
            ->assertJsonPath('data.category.slug', 'home')->assertJsonPath('data.subcategoryPills.0.href', '/categories/lighting')
            ->assertJsonCount(1, 'data.newThisWeekProducts')->assertJsonPath('data.newThisWeekProducts.0.id', $product->id);
        $this->getJson('/api/v1/discovery/categories/hidden')->assertNotFound();
    }

    public function test_home_uses_only_eligible_category_products(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Public Store', 'slug' => 'public-store',
            'publication_status' => 'published',
        ]);
        $category = Category::query()->create(['name' => 'Home', 'slug' => 'home', 'is_active' => true]);
        $product = $this->createProductWithImage($store, 'lamp', 'public');
        $product->forceFill(['category_id' => $category->id, 'published_at' => now()])->save();
        $private = $this->createProductWithImage($store, 'private-lamp', 'private');
        $private->forceFill(['category_id' => $category->id, 'published_at' => now()])->save();
        $collection = Collection::query()->create([
            'store_id' => $store->id, 'name' => 'Lighting', 'slug' => 'lighting', 'status' => 'published',
        ]);
        foreach ([$product, $private] as $index => $item) {
            CollectionProduct::query()->create([
                'store_id' => $store->id, 'collection_id' => $collection->id, 'product_id' => $item->id, 'sort_order' => $index,
            ]);
        }
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->with('objects/lamp')->andReturn('https://cdn.test/lamp.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);

        DB::table('discovery_store_follows')->insert([
            'user_id' => $owner->id, 'store_id' => $store->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->getJson('/api/v1/discovery/home')->assertOk()
            ->assertJsonCount(1, 'data.categoryProductGroups')
            ->assertJsonPath('data.categoryProductGroups.0.products.0.id', $product->id)
            ->assertJsonPath('data.trendingStores.0.store.slug', 'public-store')
            ->assertJsonPath('data.categoryStoreRail.categorySlug', 'home')
            ->assertJsonPath('data.categoryStoreRail.stores.0.store.slug', 'public-store')
            ->assertJsonCount(1, 'data.trendingStores.0.previewProducts')
            ->assertJsonCount(1, 'data.categoryProductGroups.0.products')
            ->assertJsonPath('data.heroSlides.0.headline', 'Lighting')
            ->assertJsonCount(1, 'data.spotlightGroups.0.products')
            ->assertJsonPath('data.curatedCollections.0.title', 'Lighting');
    }

    public function test_public_store_and_product_details_are_scoped_to_published_records(): void
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id, 'name' => 'Public Store', 'slug' => 'public-store',
            'publication_status' => 'published',
        ]);
        $product = $this->createProductWithImage($store, 'lamp', 'public');
        $this->createProductWithImage($store, 'private-lamp', 'private');
        $storage = Mockery::mock(MediaStorageInterface::class);
        $storage->shouldReceive('getPublicMediaUrl')->with('objects/lamp')->andReturn('https://cdn.test/lamp.webp');
        $this->app->instance(MediaStorageInterface::class, $storage);

        $this->getJson('/api/v1/stores/public-store')->assertOk()
            ->assertJsonPath('data.slug', 'public-store')->assertJsonMissingPath('data.owner_user_id');
        $this->getJson('/api/v1/stores/public-store/products/lamp')->assertOk()
            ->assertJsonPath('data.product.id', $product->id)
            ->assertJsonPath('data.product.variants.0.price.amountMinor', 1200)
            ->assertJsonPath('data.product.galleryImageUrls.0', 'https://cdn.test/lamp.webp')
            ->assertJsonCount(0, 'data.recommendations');
        $this->getJson('/api/v1/stores/public-store/products/private-lamp')->assertNotFound();
        $this->getJson('/api/v1/stores/other-store/products/lamp')->assertNotFound();
        $store->forceFill(['publication_status' => 'draft'])->save();
        $this->getJson('/api/v1/stores/public-store')->assertNotFound();
        $this->getJson('/api/v1/stores/public-store/products/lamp')->assertNotFound();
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
