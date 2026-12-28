<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION protect_conversation_message() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Conversation messages are immutable';
END;
$$;
CREATE TRIGGER conversation_message_immutable BEFORE UPDATE OR DELETE ON conversation_messages
FOR EACH ROW EXECUTE FUNCTION protect_conversation_message();
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS conversation_message_immutable ON conversation_messages');
        DB::unprepared('DROP FUNCTION IF EXISTS protect_conversation_message()');
    }
};
