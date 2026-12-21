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

final class MarketplaceProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_discovery_feed_cursor_returns_the_next_page(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        DB::table('stores')->where('id', $store)->update(['publication_status' => StorePublicationStatus::Published->value]);
        for ($index = 0; $index < 26; $index++) {
            DB::table('products')->insert([
                'id' => (string) Str::uuid(), 'store_id' => $store, 'name' => 'Bag '.$index, 'slug' => 'bag-'.$index,
                'description' => 'Canvas', 'price_minor' => 100, 'currency' => 'NGN',
                'status' => ProductStatus::Published->value, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $first = $this->getJson('/api/v1/discovery/feed')->assertOk()->assertJsonCount(25, 'data.products');
        $cursor = $first->json('data.nextCursor');
        $this->assertNotNull($cursor);
        $this->getJson('/api/v1/discovery/feed?cursor='.$cursor)->assertOk()->assertJsonCount(1, 'data.products');
    }

    public function test_public_reads_only_include_published_products_from_published_stores(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $product = $this->postJson('/api/v1/stores/'.$store.'/products', [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        DB::table('products')->where('id', $product)->update(['status' => ProductStatus::Published->value]);
        $this->getJson('/api/v1/products/'.$product)->assertNotFound();
        DB::table('stores')->where('id', $store)->update(['publication_status' => StorePublicationStatus::Published->value]);
        $this->getJson('/api/v1/products/'.$product)->assertOk()->assertJsonPath('data.isSponsored', false);
        $this->getJson('/api/v1/search?q=Bag')->assertOk()->assertJsonPath('data.0.id', $product);
        $this->getJson('/api/v1/search/suggestions?q=Bag')->assertOk()->assertJsonPath('data.0.kind', 'product');
        $this->getJson('/api/v1/discovery/feed')->assertOk()->assertJsonPath('data.products.0.id', $product);
        $this->getJson('/api/v1/search?q=Missing')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/search?q=a')->assertUnprocessable()->assertJsonValidationErrors('q');
        DB::table('stores')->where('id', $store)->update(['publication_status' => StorePublicationStatus::Suspended->value]);
        $this->getJson('/api/v1/products/'.$product)->assertNotFound();
    }
}
