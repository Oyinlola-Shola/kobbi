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
        Schema::create('platform_restrictions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('store_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('reason', 500);
            $table->timestampTz('created_at');
            $table->timestampTz('lifted_at')->nullable();
        });
        DB::statement('ALTER TABLE platform_restrictions ADD CONSTRAINT restriction_one_target CHECK ((user_id IS NULL) <> (store_id IS NULL))');
        DB::statement('CREATE UNIQUE INDEX active_user_restriction ON platform_restrictions (user_id) WHERE lifted_at IS NULL AND user_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX active_store_restriction ON platform_restrictions (store_id) WHERE lifted_at IS NULL AND store_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_restrictions');
    }
};
