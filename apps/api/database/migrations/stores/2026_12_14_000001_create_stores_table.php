<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('publication_status', 16)->default('draft');
            $table->timestamps();
            $table->index(['owner_user_id', 'created_at', 'id']);
        });

        Schema::create('store_members', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 32);
            $table->string('status', 16);
            $table->timestamps();
            $table->unique(['store_id', 'user_id']);
            $table->index(['user_id', 'role', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_members');
        Schema::dropIfExists('stores');
    }
};
