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
        Schema::create('store_member_invitations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('invited_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('email', 254);
            $table->string('role', 32);
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->index(['store_id', 'email', 'accepted_at', 'expires_at']);
            $table->foreign(['store_id', 'role'], 'store_member_invitations_store_role_foreign')
                ->references(['store_id', 'name'])->on('store_roles')->cascadeOnUpdate()->restrictOnDelete();
        });
        DB::statement('CREATE UNIQUE INDEX store_member_invitations_one_pending_unique ON store_member_invitations (store_id, email) WHERE accepted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('store_member_invitations');
    }
};
