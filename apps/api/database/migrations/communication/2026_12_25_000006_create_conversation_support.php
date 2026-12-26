<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversation_blocks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained('store_conversations')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->unique(['conversation_id', 'user_id']);
        });
        Schema::create('conversation_support_cases', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->unique()->constrained('store_conversations')->restrictOnDelete();
            $table->foreignUuid('assigned_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 24)->default('open');
            $table->timestampsTz();
        });
        Schema::create('conversation_reports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('case_id')->constrained('conversation_support_cases')->restrictOnDelete();
            $table->foreignUuid('reporter_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('message_id')->nullable()->constrained('conversation_messages')->restrictOnDelete();
            $table->string('reason', 1000);
            $table->timestampTz('created_at');
        });
        Schema::create('conversation_report_decisions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('report_id')->unique()->constrained('conversation_reports')->restrictOnDelete();
            $table->foreignUuid('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 24);
            $table->string('reason', 500);
            $table->timestampTz('created_at');
        });
        Schema::create('conversation_support_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('case_id')->constrained('conversation_support_cases')->restrictOnDelete();
            $table->foreignUuid('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 32);
            $table->text('reason');
            $table->timestampTz('created_at');
        });
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION guard_conversation_support_history() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Conversation support history is immutable';
END;
$$;
CREATE TRIGGER conversation_reports_immutable BEFORE UPDATE OR DELETE ON conversation_reports
FOR EACH ROW EXECUTE FUNCTION guard_conversation_support_history();
CREATE TRIGGER conversation_report_decisions_immutable BEFORE UPDATE OR DELETE ON conversation_report_decisions
FOR EACH ROW EXECUTE FUNCTION guard_conversation_support_history();
CREATE TRIGGER conversation_support_events_immutable BEFORE UPDATE OR DELETE ON conversation_support_events
FOR EACH ROW EXECUTE FUNCTION guard_conversation_support_history();
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_support_events');
        Schema::dropIfExists('conversation_report_decisions');
        Schema::dropIfExists('conversation_reports');
        Schema::dropIfExists('conversation_support_cases');
        Schema::dropIfExists('conversation_blocks');
        DB::statement('DROP FUNCTION IF EXISTS guard_conversation_support_history()');
    }
};
