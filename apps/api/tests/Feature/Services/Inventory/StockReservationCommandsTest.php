<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Inventory;

use App\Enums\StockReservationStatus;
use App\Enums\ProductStatus;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\User;
use App\Services\Inventory\Commands\CommitReservedStockForPaidOrderCommand;
use App\Services\Inventory\Commands\ReleaseStockReservationCommand;
use App\Services\Inventory\Commands\ReserveStockForOrderCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class StockReservationCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reservations_are_idempotent_and_prevent_overselling(): void
    {
        [$store, $variant] = $this->createInventory(5);
        $command = $this->app->make(ReserveStockForOrderCommand::class);
        $expiry = now()->addMinutes(15)->toIso8601String();

        $first = $command->reserveStockForOrder($store->id, $variant->id, 'checkout-1', 3, $expiry);
        $repeat = $command->reserveStockForOrder($store->id, $variant->id, 'checkout-1', 3, $expiry);
        $this->assertSame($first->id, $repeat->id);
        $this->assertSame(3, $repeat->quantity);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_reserved' => 3]);

        try {
            $command->reserveStockForOrder($store->id, $variant->id, 'checkout-2', 3, $expiry);
            $this->fail('The reservation must not oversell available stock.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_on_hand' => 5, 'quantity_reserved' => 3]);
        }
    }

    public function test_consuming_a_reservation_decrements_stock_once_and_records_a_movement(): void
    {
        [$store, $variant] = $this->createInventory(4);
        $buyer = User::factory()->create();
        $this->app->make(ReserveStockForOrderCommand::class)
            ->reserveStockForOrder($store->id, $variant->id, 'paid-order-1', 2, now()->addMinutes(15)->toIso8601String());
        $command = $this->app->make(CommitReservedStockForPaidOrderCommand::class);

        $first = $command->commitReservedStockForPaidOrder($buyer, $store->id, 'paid-order-1');
        $repeat = $command->commitReservedStockForPaidOrder($buyer, $store->id, 'paid-order-1');

        $this->assertSame(StockReservationStatus::Consumed, $first->status);
        $this->assertSame($first->id, $repeat->id);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_on_hand' => 2, 'quantity_reserved' => 0]);
        $this->assertDatabaseHas('stock_movements', ['movement_type' => 'consumed', 'quantity_change' => -2, 'reference' => 'paid-order-1']);
        $this->assertSame(1, StockMovement::query()->count());
    }

    public function test_release_and_expiry_restore_reserved_availability_without_changing_on_hand_stock(): void
    {
        [$store, $variant] = $this->createInventory(6);
        $reserve = $this->app->make(ReserveStockForOrderCommand::class);
        $release = $this->app->make(ReleaseStockReservationCommand::class);
        $user = User::factory()->create();
        $reserve->reserveStockForOrder($store->id, $variant->id, 'release-1', 2, now()->addMinutes(15)->toIso8601String());
        $released = $release->releaseStockReservation($user, $store->id, 'release-1');
        $reserve->reserveStockForOrder($store->id, $variant->id, 'expire-1', 3, now()->addMinute()->toIso8601String());
        $this->travel(2)->minutes();

        $this->app->make(\App\Services\Inventory\Commands\ExpireStockReservationsCommand::class)->expireStockReservations();

        $this->assertSame(StockReservationStatus::Released, $released->status);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id, 'quantity_on_hand' => 6, 'quantity_reserved' => 0]);
        $this->assertDatabaseHas('stock_reservations', ['reservation_key' => 'expire-1', 'status' => StockReservationStatus::Expired->value]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_stock_reservation_cannot_use_a_variant_from_another_store(): void
    {
        [$firstStore] = $this->createInventory(2);
        [, $foreignVariant] = $this->createInventory(2);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->app->make(ReserveStockForOrderCommand::class)
            ->reserveStockForOrder($firstStore->id, $foreignVariant->id, 'cross-store', 1, now()->addMinutes(15)->toIso8601String());
    }

    public function test_stock_reservation_rejects_unpublished_products(): void
    {
        [$store, $variant] = $this->createInventory(3, ProductStatus::Draft->value);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->app->make(ReserveStockForOrderCommand::class)
            ->reserveStockForOrder($store->id, $variant->id, 'draft-product', 1, now()->addMinutes(15)->toIso8601String());
    }

    private function createInventory(int $quantity, string $productStatus = 'published'): array
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Stock store '.$owner->id, 'slug' => 'store-'.str()->uuid(), 'publication_status' => 'draft']);
        StoreMember::query()->create([
            'store_id' => $store->id, 'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active,
        ]);
        $product = Product::query()->create([
            'store_id' => $store->id, 'name' => 'Stock product', 'slug' => 'stock-product',
            'description' => 'Test', 'status' => $productStatus,
        ]);
        $variant = ProductVariant::query()->create([
            'store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default',
            'price_minor' => 1000, 'currency' => 'NGN', 'is_default' => true, 'status' => 'active',
        ]);
        InventoryItem::query()->create([
            'store_id' => $store->id, 'product_variant_id' => $variant->id,
            'quantity_on_hand' => $quantity, 'quantity_reserved' => 0,
        ]);
        return [$store, $variant];
    }
}
