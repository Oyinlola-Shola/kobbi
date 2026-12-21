<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\StorePublicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MarketplaceIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_and_category_assignment_only_include_active_categories(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data');
        $product = $this->postJson('/api/v1/stores/'.$store['id'].'/products', [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        $category = (string) Str::uuid();
        DB::table('categories')->insert(['id' => $category, 'name' => 'Bags', 'slug' => 'bags', 'is_active' => true]);
        $this->putJson('/api/v1/stores/'.$store['id'].'/products/'.$product.'/categories', ['categoryIds' => [$category]])
            ->assertNoContent();
        DB::table('stores')->where('id', $store['id'])->update(['publication_status' => StorePublicationStatus::Published->value]);
        $this->getJson('/api/v1/discovery/index')->assertOk()->assertJsonPath('data.categorySlugs.0', 'bags')
            ->assertJsonCount(0, 'data.products');
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonPath('data.0.slug', 'bags');
        $this->getJson('/api/v1/discovery/categories/bags')->assertOk()->assertJsonPath('data.category.slug', 'bags')
            ->assertJsonCount(0, 'data.products');
        $this->getJson('/api/v1/discovery/categories/missing')->assertNotFound();
    }
}
