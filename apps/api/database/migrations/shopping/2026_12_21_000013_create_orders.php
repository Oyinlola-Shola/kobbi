<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('store_id')->constrained()->restrictOnDelete();
            $table->uuid('cart_id');
            $table->uuid('shipping_option_id');
            $table->string('status', 32);
            $table->bigInteger('subtotal_minor');
            $table->bigInteger('shipping_minor');
            $table->bigInteger('total_minor');
            $table->char('currency', 3);
            $table->json('delivery_address');
            $table->string('idempotency_key_hash', 64);
            $table->string('request_hash', 64);
            $table->timestamps();
            $table->unique(['buyer_user_id', 'idempotency_key_hash']);
            $table->unique(['id', 'store_id']);
            $table->foreign(['cart_id', 'store_id'])->references(['id', 'store_id'])->on('carts')->restrictOnDelete();
            $table->foreign(['shipping_option_id', 'store_id'])->references(['id', 'store_id'])->on('shipping_options')->restrictOnDelete();
        });
        Schema::create('order_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('store_id');
            $table->uuid('product_variant_id');
            $table->string('product_name', 160);
            $table->string('variant_name', 160);
            $table->unsignedInteger('quantity');
            $table->bigInteger('unit_price_minor');
            $table->char('currency', 3);
            $table->foreign(['order_id', 'store_id'])->references(['id', 'store_id'])->on('orders')->restrictOnDelete();
            $table->foreign(['product_variant_id', 'store_id'])->references(['id', 'store_id'])->on('product_variants')->restrictOnDelete();
        });
        Schema::create('stock_reservations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('store_id');
            $table->uuid('product_variant_id');
            $table->unsignedInteger('quantity');
            $table->timestamp('released_at')->nullable();
            $table->timestamp('created_at');
            $table->unique(['order_id', 'product_variant_id']);
            $table->foreign(['order_id', 'store_id'])->references(['id', 'store_id'])->on('orders')->restrictOnDelete();
            $table->foreign(['product_variant_id', 'store_id'])->references(['id', 'store_id'])->on('product_variants')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
