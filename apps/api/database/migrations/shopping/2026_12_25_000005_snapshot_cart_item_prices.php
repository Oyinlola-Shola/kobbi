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
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->bigInteger('price_at_add_minor')->nullable();
            $table->string('currency_at_add', 3)->nullable();
        });
        DB::statement('UPDATE cart_items c SET price_at_add_minor = v.price_minor, currency_at_add = v.currency
            FROM product_variants v WHERE v.id = c.product_variant_id AND v.store_id = c.store_id');
        DB::statement('ALTER TABLE cart_items ALTER COLUMN price_at_add_minor SET NOT NULL, ALTER COLUMN currency_at_add SET NOT NULL');
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropColumn(['price_at_add_minor', 'currency_at_add']);
        });
    }
};
