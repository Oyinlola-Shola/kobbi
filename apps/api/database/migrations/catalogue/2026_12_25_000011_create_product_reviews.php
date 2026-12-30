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
        Schema::create('product_reviews', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('order_item_id')->constrained('order_items')->restrictOnDelete();
            $table->unsignedSmallInteger('rating');
            $table->string('body', 2000);
            $table->timestampsTz();
            $table->unique(['product_id', 'user_id']);
            $table->index(['product_id', 'created_at', 'id']);
        });
        DB::statement('ALTER TABLE product_reviews ADD CONSTRAINT product_review_rating_valid CHECK (rating BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
