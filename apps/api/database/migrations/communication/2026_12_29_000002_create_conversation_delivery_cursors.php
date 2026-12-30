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
        Schema::create('conversation_delivery_cursors', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained('store_conversations')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->uuid('message_id');
            $table->foreign(['conversation_id', 'message_id'])->references(['conversation_id', 'id'])
                ->on('conversation_messages')->restrictOnDelete();
            $table->timestampsTz();
            $table->unique(['conversation_id', 'user_id']);
        });
        DB::statement('INSERT INTO conversation_delivery_cursors (id, conversation_id, user_id, message_id, created_at, updated_at)
            SELECT id, conversation_id, user_id, message_id, created_at, updated_at FROM conversation_read_cursors');
    }

    public function down(): void
    {
        if (DB::table('conversation_delivery_cursors')->exists()) {
            throw new RuntimeException('Delivery history prevents rollback.');
        }
        Schema::dropIfExists('conversation_delivery_cursors');
    }
};
