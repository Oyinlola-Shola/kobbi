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
        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->unsignedBigInteger('sequence')->nullable();
            $table->string('client_message_id', 128)->nullable();
            $table->string('sender_display_name')->nullable();
        });
        DB::statement('UPDATE conversation_messages m SET sequence = ranked.position FROM (
            SELECT id, row_number() OVER (PARTITION BY conversation_id ORDER BY created_at, id) AS position
            FROM conversation_messages
        ) ranked WHERE m.id = ranked.id');
        DB::statement('UPDATE conversation_messages m SET sender_display_name = u.name FROM users u WHERE u.id = m.sender_user_id');
        DB::statement('ALTER TABLE conversation_messages ALTER COLUMN sequence SET NOT NULL, ALTER COLUMN sender_display_name SET NOT NULL');
        DB::statement('ALTER TABLE conversation_messages ADD CONSTRAINT conversation_sequence_positive CHECK (sequence > 0)');
        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->unique(['conversation_id', 'sequence']);
            $table->unique(['conversation_id', 'sender_user_id', 'client_message_id'], 'conversation_message_client_unique');
        });
    }

    public function down(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->dropUnique(['conversation_id', 'sequence']);
            $table->dropUnique('conversation_message_client_unique');
            $table->dropColumn(['sequence', 'client_message_id', 'sender_display_name']);
        });
    }
};
