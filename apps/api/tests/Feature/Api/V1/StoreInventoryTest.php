<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_history_is_scoped_to_the_store(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $first = $this->postJson('/api/v1/stores', ['name' => 'First'])->assertCreated()->json('data.id');
        $second = $this->postJson('/api/v1/stores', ['name' => 'Second'])->assertCreated()->json('data.id');
        $product = ['name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN']];
        $this->postJson('/api/v1/stores/'.$first.'/products', $product)->assertCreated();
        $variant = DB::table('product_variants')->where('store_id', $first)->value('id');
        $this->postJson('/api/v1/stores/'.$first.'/inventory/'.$variant.'/adjustments', [
            'delta' => 5, 'reason' => 'Opening stock',
        ])->assertCreated();
        $this->assertDatabaseHas('stock_movements', ['store_id' => $first, 'quantity_delta' => 5]);
        $this->getJson('/api/v1/stores/'.$second.'/stock-movements')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_adjustments_record_movements_and_reject_negative_stock(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/stores/'.$store.'/products', [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 100, 'currency' => 'NGN'],
        ])->assertCreated();
        $path = '/api/v1/stores/'.$store.'/inventory';
        $variant = $this->getJson($path)->assertOk()->json('data.0.variantId');
        $this->postJson($path.'/'.$variant.'/adjustments', ['delta' => 10, 'reason' => 'Opening stock'])
            ->assertCreated()->assertJsonPath('data.quantityOnHand', 10);
        $this->postJson($path.'/'.$variant.'/adjustments', ['delta' => -11, 'reason' => 'Correction'])
            ->assertConflict()->assertJsonPath('error.code', 'INSUFFICIENT_INVENTORY');
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant, 'quantity_on_hand' => 10]);
    }
}
