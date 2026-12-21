<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collections', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180);
            $table->string('status', 16);
            $table->timestamps();
            $table->unique(['store_id', 'slug']);
            $table->unique(['id', 'store_id']);
        });
        Schema::create('collection_products', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('collection_id');
            $table->uuid('product_id');
            $table->unsignedInteger('position');
            $table->unique(['collection_id', 'product_id']);
            $table->foreign(['collection_id', 'store_id'])->references(['id', 'store_id'])->on('collections')->cascadeOnDelete();
            $table->foreign(['product_id', 'store_id'])->references(['id', 'store_id'])->on('products')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_products');
        Schema::dropIfExists('collections');
    }
};
