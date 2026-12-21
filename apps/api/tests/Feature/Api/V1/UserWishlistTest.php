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

final class UserWishlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_wishlist_is_owned_and_hides_unpublished_products(): void
    {
        $seller = User::factory()->create();
        Sanctum::actingAs($seller);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $product = $this->postJson('/api/v1/stores/'.$store.'/products', [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        $buyer = User::factory()->create();
        Sanctum::actingAs($buyer);
        $path = '/api/v1/users/me/wishlist';
        $this->putJson($path.'/'.$product)->assertNotFound();
        DB::table('stores')->where('id', $store)->update(['publication_status' => StorePublicationStatus::Published->value]);
        DB::table('products')->where('id', $product)->update(['status' => ProductStatus::Published->value]);
        $this->putJson($path.'/'.$product)->assertNoContent();
        $this->getJson($path)->assertOk()->assertJsonPath('data.0.id', $product);
        Sanctum::actingAs($seller);
        $this->getJson($path)->assertOk()->assertJsonCount(0, 'data');
    }
}
