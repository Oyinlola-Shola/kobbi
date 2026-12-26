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
        Schema::create('shipping_options', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('country_code', 2);
            $table->bigInteger('price_minor');
            $table->string('currency', 3);
            $table->boolean('active')->default(true);
            $table->timestampsTz();
            $table->unique(['id', 'store_id']);
        });
        DB::statement('ALTER TABLE shipping_options ADD CONSTRAINT shipping_price_nonnegative CHECK (price_minor >= 0)');
        Schema::create('orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->uuid('cart_id');
            $table->uuid('shipping_option_id');
            $table->string('idempotency_key', 64);
            $table->string('fingerprint', 64);
            $table->string('status', 32);
            $table->string('currency', 3);
            $table->bigInteger('subtotal_minor');
            $table->bigInteger('shipping_minor');
            $table->bigInteger('commission_minor');
            $table->unsignedInteger('commission_basis_points');
            $table->bigInteger('total_minor');
            $table->jsonb('address_snapshot');
            $table->string('shipping_name', 120);
            $table->timestampTz('expires_at');
            $table->timestampsTz();
            $table->unique(['buyer_user_id', 'idempotency_key']);
            $table->unique(['id', 'store_id']);
            $table->foreign(['shipping_option_id', 'store_id'])->references(['id', 'store_id'])->on('shipping_options')->restrictOnDelete();
            $table->index(['store_id', 'created_at', 'id']);
            $table->index(['buyer_user_id', 'created_at', 'id']);
        });
        DB::statement('ALTER TABLE orders ADD CONSTRAINT order_amounts_valid CHECK (subtotal_minor > 0 AND shipping_minor >= 0 AND commission_minor >= 0 AND commission_minor <= total_minor AND total_minor = subtotal_minor + shipping_minor AND commission_basis_points <= 10000)');
        Schema::create('order_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('store_id');
            $table->uuid('product_id');
            $table->uuid('variant_id');
            $table->uuid('reservation_id')->unique();
            $table->string('product_name');
            $table->string('variant_name');
            $table->string('sku')->nullable();
            $table->bigInteger('unit_price_minor');
            $table->unsignedInteger('quantity');
            $table->string('currency', 3);
            $table->foreign(['order_id', 'store_id'])->references(['id', 'store_id'])->on('orders')->restrictOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('variant_id')->references('id')->on('product_variants')->restrictOnDelete();
            $table->foreign('reservation_id')->references('id')->on('stock_reservations')->restrictOnDelete();
            $table->unique(['order_id', 'variant_id']);
        });
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_item_amount_valid CHECK (unit_price_minor > 0 AND quantity > 0)');
        Schema::create('order_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 32);
            $table->timestampTz('created_at');
        });
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION guard_order_snapshot() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_TABLE_NAME = 'orders' AND TG_OP = 'UPDATE' AND
        (to_jsonb(NEW) - 'status' - 'updated_at') = (to_jsonb(OLD) - 'status' - 'updated_at') THEN
        RETURN NEW;
    END IF;
    RAISE EXCEPTION 'Order snapshots and events are immutable';
END;
$$;
CREATE TRIGGER orders_snapshot_immutable BEFORE UPDATE OR DELETE ON orders FOR EACH ROW EXECUTE FUNCTION guard_order_snapshot();
CREATE TRIGGER order_items_immutable BEFORE UPDATE OR DELETE ON order_items FOR EACH ROW EXECUTE FUNCTION guard_order_snapshot();
CREATE TRIGGER order_events_immutable BEFORE UPDATE OR DELETE ON order_events FOR EACH ROW EXECUTE FUNCTION guard_order_snapshot();
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('shipping_options');
        DB::statement('DROP FUNCTION IF EXISTS guard_order_snapshot()');
    }
};
