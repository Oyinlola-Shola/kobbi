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
        Schema::create('carts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('store_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'store_id']);
            $table->unique(['id', 'store_id']);
        });
        Schema::create('cart_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('cart_id');
            $table->uuid('store_id');
            $table->uuid('product_variant_id');
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['cart_id', 'product_variant_id']);
            $table->foreign(['cart_id', 'store_id'])->references(['id', 'store_id'])->on('carts')->cascadeOnDelete();
            $table->foreign(['product_variant_id', 'store_id'])->references(['id', 'store_id'])->on('product_variants')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE cart_items ADD CONSTRAINT cart_items_quantity_check CHECK (quantity > 0 AND quantity <= 99)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
