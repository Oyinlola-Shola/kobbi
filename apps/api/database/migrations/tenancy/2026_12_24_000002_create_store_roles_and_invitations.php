<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_roles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->jsonb('permissions');
            $table->timestamps();
            $table->unique(['store_id', 'id']);
            $table->unique(['store_id', 'name']);
        });
        Schema::table('store_members', function (Blueprint $table): void {
            $table->uuid('store_role_id')->nullable();
            $table->foreign(['store_id', 'store_role_id'])->references(['store_id', 'id'])->on('store_roles')->restrictOnDelete();
        });
        Schema::create('store_invitations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->uuid('store_role_id');
            $table->foreign(['store_id', 'store_role_id'])->references(['store_id', 'id'])->on('store_roles')->restrictOnDelete();
            $table->string('email', 254);
            $table->string('token_hash', 64)->unique();
            $table->foreignUuid('invited_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('expires_at');
            $table->timestampTz('accepted_at')->nullable();
            $table->timestamps();
            $table->index(['store_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_invitations');
        Schema::table('store_members', function (Blueprint $table): void {
            $table->dropForeign(['store_id', 'store_role_id']);
            $table->dropColumn('store_role_id');
        });
        Schema::dropIfExists('store_roles');
    }
};
