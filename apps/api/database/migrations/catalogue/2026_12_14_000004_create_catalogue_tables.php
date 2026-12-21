<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('parent_id')->nullable();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('categories', function (Blueprint $table): void {
            $table->foreign('parent_id')->references('id')->on('categories')->nullOnDelete();
        });
        Schema::create('brands', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('product_attributes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 80);
            $table->string('key', 80)->unique();
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 180);
            $table->string('slug', 200);
            $table->text('description');
            $table->string('status', 16)->default('draft');
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'slug']);
            $table->unique(['id', 'store_id']);
            $table->index(['store_id', 'status', 'created_at']);
        });
        Schema::create('product_slug_redirects', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->string('old_slug', 200);
            $table->string('new_slug', 200);
            $table->timestampTz('created_at');
            $table->unique(['store_id', 'old_slug']);
            $table->foreign(['product_id', 'store_id'])->references(['id', 'store_id'])->on('products')->cascadeOnDelete();
        });
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('sku', 100)->nullable();
            $table->unsignedBigInteger('price_minor');
            $table->char('currency', 3);
            $table->boolean('is_default')->default(false);
            $table->string('status', 16)->default('active');
            $table->timestamps();
            $table->unique(['id', 'store_id']);
            $table->unique(['store_id', 'sku']);
            $table->foreign(['product_id', 'store_id'])->references(['id', 'store_id'])->on('products')->cascadeOnDelete();
        });
        Schema::create('product_attribute_values', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('attribute_id')->constrained('product_attributes')->cascadeOnDelete();
            $table->string('value', 180);
            $table->unique(['product_id', 'attribute_id']);
            $table->foreign(['product_id', 'store_id'])->references(['id', 'store_id'])->on('products')->cascadeOnDelete();
        });
        Schema::create('product_images', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->uuid('media_file_id');
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
            $table->unique(['product_id', 'sort_order']);
            $table->unique(['product_id', 'media_file_id']);
            $table->foreign(['product_id', 'store_id'])->references(['id', 'store_id'])->on('products')->cascadeOnDelete();
            $table->foreign(['media_file_id', 'store_id'])->references(['id', 'store_id'])->on('media_files')->restrictOnDelete();
        });
        Schema::create('collections', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->text('description')->nullable();
            $table->string('status', 16)->default('draft');
            $table->timestamps();
            $table->unique(['store_id', 'slug']);
            $table->unique(['id', 'store_id']);
        });
        Schema::create('collection_products', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('collection_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order');
            $table->unique(['collection_id', 'product_id']);
            $table->foreign(['collection_id', 'store_id'])->references(['id', 'store_id'])->on('collections')->cascadeOnDelete();
            $table->foreign(['product_id', 'store_id'])->references(['id', 'store_id'])->on('products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_products');
        Schema::dropIfExists('collections');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_attribute_values');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_slug_redirects');
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_attributes');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
    }
};
