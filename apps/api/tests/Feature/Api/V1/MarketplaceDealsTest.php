<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MarketplaceDealsTest extends TestCase
{
    use RefreshDatabase;

    public function test_deals_require_a_higher_comparison_price_and_publication(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $path = '/api/v1/stores/'.$store.'/products';
        $data = ['name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN']];
        $this->postJson($path, $data + ['compareAtMinor' => 100])
            ->assertUnprocessable()->assertJsonValidationErrors('compareAtMinor');
        $id = $this->postJson($path, $data + ['compareAtMinor' => 150])
            ->assertCreated()->assertJsonPath('data.compareAtMinor', 150)->json('data.id');
        $this->getJson('/api/v1/deals')->assertOk()->assertJsonCount(0, 'data');
        DB::table('products')->where('id', $id)->update(['status' => ProductStatus::Published->value]);
        DB::table('stores')->where('id', $store)->update(['publication_status' => StorePublicationStatus::Published->value]);
        foreach (['/api/v1/deals', '/api/v1/discovery/deals'] as $url) {
            $this->getJson($url)->assertOk()->assertJsonPath('data.0.id', $id)
                ->assertJsonPath('data.0.compareAtMinor', 150);
        }
    }
}
