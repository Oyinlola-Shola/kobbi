<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('product_id');
            $table->uuid('media_file_id');
            $table->unsignedInteger('position');
            $table->unique(['product_id', 'media_file_id']);
            $table->foreign(['product_id', 'store_id'])->references(['id', 'store_id'])->on('products')->cascadeOnDelete();
            $table->foreign(['media_file_id', 'store_id'])->references(['id', 'store_id'])->on('media_files')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
