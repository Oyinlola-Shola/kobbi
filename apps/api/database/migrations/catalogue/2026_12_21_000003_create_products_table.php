<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180);
            $table->text('description');
            $table->unsignedBigInteger('price_minor');
            $table->char('currency', 3);
            $table->string('status', 16)->default('draft');
            $table->timestamps();
            $table->unique(['store_id', 'slug']);
            $table->unique(['id', 'store_id']);
            $table->index(['store_id', 'status', 'created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
