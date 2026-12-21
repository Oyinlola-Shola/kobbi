<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MarketplaceHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_store_product_filters_only_show_public_products(): void
    {
        $this->getJson('/api/v1/discovery/home')->assertOk()->assertJsonPath('data.categoryStoreRail', null);
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $slug = DB::table('stores')->where('id', $store)->value('slug');
        $path = '/api/v1/stores/'.$store.'/products';
        $first = $this->postJson($path, ['name' => 'Bag', 'description' => 'Canvas',
            'price' => ['amountMinor' => 100, 'currency' => 'NGN'], 'compareAtMinor' => 150])->assertCreated()->json('data.id');
        $second = $this->postJson($path, ['name' => 'Hat', 'description' => 'Cotton',
            'price' => ['amountMinor' => 200, 'currency' => 'NGN']])->assertCreated()->json('data.id');
        DB::table('stores')->where('id', $store)->update(['publication_status' => StorePublicationStatus::Published->value]);
        DB::table('products')->whereIn('id', [$first, $second])->update(['status' => ProductStatus::Published->value]);
        $category = (string) Str::uuid();
        DB::table('categories')->insert(['id' => $category, 'name' => 'Accessories', 'slug' => 'accessories', 'is_active' => true]);
        DB::table('product_categories')->insert(['id' => (string) Str::uuid(), 'store_id' => $store, 'product_id' => $first, 'category_id' => $category]);
        $public = '/api/v1/stores/'.$slug.'/products';
        $this->getJson($public.'?sort=priceDescending')->assertOk()->assertJsonPath('data.0.id', $second);
        $this->getJson($public.'?on_sale=1&max_price_minor=120')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $first);
        $this->getJson($public.'?in_stock=1')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($public.'/bag')->assertOk()->assertJsonPath('data.id', $first);
        $this->getJson('/api/v1/discovery/home')->assertOk()->assertJsonPath('data.categoryProductGroups.0.products.0.id', $first)
            ->assertJsonPath('data.categoryStoreRail.categorySlug', 'accessories');
    }
}
