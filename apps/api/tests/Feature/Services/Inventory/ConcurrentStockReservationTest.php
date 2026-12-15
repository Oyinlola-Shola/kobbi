<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Inventory;

use App\Enums\ProductStatus;
use App\Enums\ProductVariantStatus;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\User;
use App\Services\Inventory\Commands\ReserveStockForOrderCommand;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ConcurrentStockReservationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_concurrent_reservations_cannot_oversell_stock(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('The PHP process control extension is required for PostgreSQL concurrency coverage.');
        }

        [$store, $variant] = $this->createInventory(1);
        $expiry = now()->addMinutes(15)->toIso8601String();
        $children = [];

        for ($index = 0; $index < 2; $index++) {
            $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
            $processId = pcntl_fork();
            if ($processId === -1) {
                $this->fail('Unable to start a concurrent reservation process.');
            }
            if ($processId === 0) {
                fclose($sockets[0]);
                $this->runReservationProcess($sockets[1], $store->id, $variant->id, $index, $expiry);
            }
            fclose($sockets[1]);
            $children[] = ['processId' => $processId, 'socket' => $sockets[0]];
        }

        foreach ($children as $child) {
            $this->assertSame("ready\n", fgets($child['socket']));
        }
        foreach ($children as $child) {
            fwrite($child['socket'], "start\n");
            fflush($child['socket']);
        }

        $results = [];
        foreach ($children as $child) {
            $results[] = trim((string) fgets($child['socket']));
            fclose($child['socket']);
            pcntl_waitpid($child['processId'], $status);
            $this->assertSame(0, pcntl_wexitstatus($status));
        }

        $this->assertSame(1, count(array_filter($results, fn (string $result): bool => $result === 'reserved')));
        $this->assertSame(1, count(array_filter($results, fn (string $result): bool => $result === 'rejected')));
        DB::purge();
        $this->assertDatabaseHas('inventory_items', [
            'product_variant_id' => $variant->id,
            'quantity_on_hand' => 1,
            'quantity_reserved' => 1,
        ]);
    }

    private function runReservationProcess($socket, string $storeId, string $variantId, int $index, string $expiry): never
    {
        fwrite($socket, "ready\n");
        fflush($socket);
        fgets($socket);
        DB::purge();
        try {
            app(ReserveStockForOrderCommand::class)->reserveStockForOrder(
                $storeId,
                $variantId,
                'concurrent-checkout-'.$index,
                1,
                $expiry,
            );
            fwrite($socket, "reserved\n");
        } catch (ValidationException) {
            fwrite($socket, "rejected\n");
        } catch (\Throwable) {
            fwrite($socket, "unexpected-error\n");
        }
        fflush($socket);
        fclose($socket);
        exit(0);
    }

    private function createInventory(int $quantity): array
    {
        $owner = User::factory()->create();
        $store = Store::query()->create([
            'owner_user_id' => $owner->id,
            'name' => 'Concurrent stock store',
            'slug' => 'concurrent-stock-'.str()->uuid(),
            'publication_status' => 'draft',
        ]);
        StoreMember::query()->create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'role' => StoreMemberRole::Owner,
            'status' => StoreMemberStatus::Active,
        ]);
        $product = Product::query()->create([
            'store_id' => $store->id,
            'name' => 'Concurrent stock product',
            'slug' => 'concurrent-stock-product',
            'description' => 'Test',
            'status' => ProductStatus::Published,
        ]);
        $variant = ProductVariant::query()->create([
            'store_id' => $store->id,
            'product_id' => $product->id,
            'name' => 'Default',
            'price_minor' => 1000,
            'currency' => 'NGN',
            'is_default' => true,
            'status' => ProductVariantStatus::Active,
        ]);
        InventoryItem::query()->create([
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'quantity_on_hand' => $quantity,
            'quantity_reserved' => 0,
        ]);

        return [$store, $variant];
    }
}
