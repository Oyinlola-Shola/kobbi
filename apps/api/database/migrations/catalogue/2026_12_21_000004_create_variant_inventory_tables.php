<?php

declare(strict_types=1);

use App\Constants\InventoryLimits;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->uuid('product_id');
            $table->string('name', 160);
            $table->timestamps();
            $table->unique(['id', 'store_id']);
            $table->foreign(['product_id', 'store_id'])->references(['id', 'store_id'])->on('products')->cascadeOnDelete();
        });
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('product_variant_id')->unique();
            $table->bigInteger('quantity_on_hand')->default(0);
            $table->bigInteger('quantity_reserved')->default(0);
            $table->timestamps();
            $table->unique(['id', 'store_id']);
            $table->foreign(['product_variant_id', 'store_id'])->references(['id', 'store_id'])->on('product_variants')->cascadeOnDelete();
        });
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('inventory_item_id');
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->bigInteger('quantity_delta');
            $table->string('reason', 255);
            $table->timestamp('created_at');
            $table->foreign(['inventory_item_id', 'store_id'])->references(['id', 'store_id'])->on('inventory_items')->restrictOnDelete();
            $table->index(['store_id', 'created_at', 'id']);
        });
        DB::table('products')->orderBy('id')->chunk(100, function ($products): void {
            foreach ($products as $product) {
                $variantId = (string) Str::uuid();
                DB::table('product_variants')->insert([
                    'id' => $variantId, 'store_id' => $product->store_id, 'product_id' => $product->id,
                    'name' => InventoryLimits::DEFAULT_VARIANT_NAME, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('inventory_items')->insert([
                    'id' => (string) Str::uuid(), 'store_id' => $product->store_id, 'product_variant_id' => $variantId,
                    'quantity_on_hand' => 0, 'quantity_reserved' => 0, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('product_variants');
    }
};
