<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_variant_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->unsignedInteger('quantity_reserved')->default(0);
            $table->timestamps();
            $table->unique('product_variant_id');
            $table->unique(['id', 'store_id']);
            $table->foreign(['product_variant_id', 'store_id'])->references(['id', 'store_id'])->on('product_variants')->cascadeOnDelete();
        });
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('inventory_item_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->string('movement_type', 24);
            $table->integer('quantity_change');
            $table->string('reason', 240);
            $table->string('reference', 160)->nullable();
            $table->timestampTz('created_at');
            $table->foreign(['inventory_item_id', 'store_id'])->references(['id', 'store_id'])->on('inventory_items')->cascadeOnDelete();
        });
        Schema::create('stock_reservations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('inventory_item_id')->constrained()->restrictOnDelete();
            $table->string('reservation_key', 100);
            $table->unsignedInteger('quantity');
            $table->string('status', 16)->default('reserved');
            $table->timestampTz('expires_at');
            $table->timestampTz('resolved_at')->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'reservation_key']);
            $table->foreign(['inventory_item_id', 'store_id'])->references(['id', 'store_id'])->on('inventory_items')->cascadeOnDelete();
        });
        DB::statement('ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_quantity_check CHECK (quantity_on_hand >= 0 AND quantity_reserved >= 0 AND quantity_reserved <= quantity_on_hand)');
        DB::statement('ALTER TABLE stock_reservations ADD CONSTRAINT stock_reservations_quantity_check CHECK (quantity > 0)');
        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_quantity_check CHECK (quantity_change <> 0)');
        DB::unprepared("CREATE OR REPLACE FUNCTION reject_stock_movement_mutation() RETURNS trigger LANGUAGE plpgsql AS 'BEGIN RAISE EXCEPTION ''stock movements are append only''; END;'");
        DB::unprepared('DROP TRIGGER IF EXISTS stock_movements_immutable ON stock_movements');
        DB::unprepared('CREATE TRIGGER stock_movements_immutable BEFORE UPDATE OR DELETE ON stock_movements FOR EACH ROW EXECUTE FUNCTION reject_stock_movement_mutation()');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS stock_movements_immutable ON stock_movements');
        DB::unprepared('DROP FUNCTION IF EXISTS reject_stock_movement_mutation()');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory_items');
    }
};
