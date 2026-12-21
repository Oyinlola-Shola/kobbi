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

final class UserCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_uses_store_scoped_stock_and_server_prices(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $product = $this->postJson('/api/v1/stores/'.$store.'/products', [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 12500, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        $variant = DB::table('product_variants')->where('product_id', $product)->value('id');
        DB::table('stores')->where('id', $store)->update(['publication_status' => StorePublicationStatus::Published->value]);
        DB::table('products')->where('id', $product)->update(['status' => ProductStatus::Published->value]);
        DB::table('inventory_items')->where('product_variant_id', $variant)->update(['quantity_on_hand' => 3]);
        $buyer = User::factory()->create();
        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/carts/'.$store.'/items', ['variantId' => $variant, 'quantity' => 4])->assertConflict();
        $this->postJson('/api/v1/carts/'.$store.'/items', ['variantId' => $variant, 'quantity' => 2])->assertNoContent();
        $this->getJson('/api/v1/carts')->assertOk()->assertJsonPath('data.0.items.0.unitPrice.amountMinor', 12500);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/carts')->assertOk()->assertJsonCount(0, 'data');
    }
}
