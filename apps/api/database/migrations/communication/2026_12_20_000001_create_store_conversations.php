<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_conversations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('customer_user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('last_message_at')->nullable();
            $table->timestampsTz();
            $table->unique(['store_id', 'customer_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_conversations');
    }
};
