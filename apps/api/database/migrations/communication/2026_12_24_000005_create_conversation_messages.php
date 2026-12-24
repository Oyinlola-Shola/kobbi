<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversation_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained('store_conversations')->restrictOnDelete();
            $table->foreignUuid('sender_user_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->timestampTz('created_at');
            $table->unique(['conversation_id', 'id']);
            $table->index(['conversation_id', 'created_at', 'id']);
        });
        Schema::create('conversation_read_cursors', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained('store_conversations')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->uuid('message_id');
            $table->foreign(['conversation_id', 'message_id'])->references(['conversation_id', 'id'])->on('conversation_messages')->restrictOnDelete();
            $table->timestampsTz();
            $table->unique(['conversation_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_read_cursors');
        Schema::dropIfExists('conversation_messages');
    }
};
