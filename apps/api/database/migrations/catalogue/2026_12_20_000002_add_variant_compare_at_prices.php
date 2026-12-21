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
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->bigInteger('compare_at_price_minor')->nullable();
        });
        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT product_variants_compare_at_price_check CHECK (compare_at_price_minor IS NULL OR compare_at_price_minor > price_minor)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE product_variants DROP CONSTRAINT IF EXISTS product_variants_compare_at_price_check');
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropColumn('compare_at_price_minor');
        });
    }
};
