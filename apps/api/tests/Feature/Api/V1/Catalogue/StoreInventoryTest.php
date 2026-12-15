<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Catalogue;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_owner_can_adjust_stock_with_reason_for_a_variant(): void
    {
        [$owner, $store, $variant, $inventory] = $this->createInventory(5, 0);
        Product::query()->where('store_id', $store->id)->update(['status' => 'published']);
        Sanctum::actingAs($owner);

        $this->postJson($this->path($store, $variant), ['quantityChange' => 4, 'reason' => 'Received shipment'])
            ->assertOk()->assertJsonPath('data.quantityOnHand', 9)->assertJsonPath('data.quantityReserved', 0);

        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $inventory->id, 'user_id' => $owner->id,
            'movement_type' => 'adjustment', 'quantity_change' => 4, 'reason' => 'Received shipment',
        ]);
    }

    public function test_only_the_store_owner_can_read_exact_inventory_quantities(): void
    {
        [$owner, $store, $variant] = $this->createInventory(5, 2);
        Sanctum::actingAs($owner);

        $this->getJson('/api/v1/stores/'.$store->id.'/inventory')
            ->assertOk()->assertJsonPath('data.0.variantId', $variant->id)
            ->assertJsonPath('data.0.quantityOnHand', 5)
            ->assertJsonPath('data.0.quantityReserved', 2)
            ->assertJsonPath('data.0.quantityAvailable', 3);

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/stores/'.$store->id.'/inventory')->assertNotFound();
    }

    public function test_adjustment_cannot_reduce_stock_below_reserved_quantity(): void
    {
        [$owner, $store, $variant, $inventory] = $this->createInventory(5, 3);
        Sanctum::actingAs($owner);

        $this->postJson($this->path($store, $variant), ['quantityChange' => -3, 'reason' => 'Correct count'])
            ->assertUnprocessable()->assertJsonValidationErrors('quantityChange');

        $this->assertDatabaseHas('inventory_items', ['id' => $inventory->id, 'quantity_on_hand' => 5, 'quantity_reserved' => 3]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_adjustment_cannot_make_stock_negative(): void
    {
        [$owner, $store, $variant, $inventory] = $this->createInventory(5, 0);
        Sanctum::actingAs($owner);

        $this->postJson($this->path($store, $variant), ['quantityChange' => -6, 'reason' => 'Correct stock count'])
            ->assertUnprocessable()->assertJsonValidationErrors('quantityChange');

        $this->assertDatabaseHas('inventory_items', ['id' => $inventory->id, 'quantity_on_hand' => 5, 'quantity_reserved' => 0]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_database_rejects_negative_inventory_quantities(): void
    {
        [, , , $inventory] = $this->createInventory(5, 0);
        $this->expectException(QueryException::class);

        InventoryItem::query()->whereKey($inventory->id)->update(['quantity_on_hand' => -1]);
    }

    public function test_stock_movement_updates_are_rejected_by_the_database(): void
    {
        [$owner, $store, , $inventory] = $this->createInventory(5, 0);
        $movement = StockMovement::query()->create([
            'store_id' => $store->id, 'inventory_item_id' => $inventory->id, 'user_id' => $owner->id,
            'movement_type' => 'adjustment', 'quantity_change' => 1, 'reason' => 'Received shipment',
            'created_at' => now(),
        ]);
        $this->expectException(QueryException::class);

        $movement->forceFill(['reason' => 'Changed reason'])->save();
    }

    public function test_stock_movement_deletes_are_rejected_by_the_database(): void
    {
        [$owner, $store, , $inventory] = $this->createInventory(5, 0);
        $movement = StockMovement::query()->create([
            'store_id' => $store->id, 'inventory_item_id' => $inventory->id, 'user_id' => $owner->id,
            'movement_type' => 'adjustment', 'quantity_change' => 1, 'reason' => 'Received shipment',
            'created_at' => now(),
        ]);
        $this->expectException(QueryException::class);

        $movement->delete();
    }

    public function test_non_owner_cannot_adjust_another_store_variant(): void
    {
        [$owner, $store, $variant, $inventory] = $this->createInventory(5, 0);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson($this->path($store, $variant), ['quantityChange' => 1, 'reason' => 'Received shipment'])
            ->assertNotFound();

        $this->assertDatabaseHas('inventory_items', ['id' => $inventory->id, 'quantity_on_hand' => 5]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    private function createInventory(int $quantity, int $reserved): array
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Inventory Store', 'slug' => 'store-'.str()->uuid(), 'publication_status' => 'draft']);
        StoreMember::query()->create([
            'store_id' => $store->id, 'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active,
        ]);
        $product = Product::query()->create([
            'store_id' => $store->id, 'name' => 'Inventory Product', 'slug' => fake()->unique()->slug(),
            'description' => 'Inventory test product', 'status' => 'draft',
        ]);
        $variant = ProductVariant::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default',
            'price_minor' => 1000, 'currency' => 'NGN', 'is_default' => true, 'status' => 'active',
        ]);
        $inventory = InventoryItem::query()->create([
            'store_id' => $store->id, 'product_variant_id' => $variant->id,
            'quantity_on_hand' => $quantity, 'quantity_reserved' => $reserved,
        ]);
        return [$owner, $store, $variant, $inventory];
    }

    private function path(Store $store, ProductVariant $variant): string
    {
        return '/api/v1/stores/'.$store->id.'/variants/'.$variant->id.'/inventory/adjustments';
    }
}
