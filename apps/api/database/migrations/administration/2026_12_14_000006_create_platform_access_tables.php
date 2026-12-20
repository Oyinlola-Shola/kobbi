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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('platform_role', 16)->nullable()->index();
        });
        Schema::create('platform_access_mutexes', function (Blueprint $table): void {
            $table->unsignedSmallInteger('id')->primary();
        });
        DB::table('platform_access_mutexes')->insert(['id' => 1]);
        Schema::create('platform_user_permissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('granted_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('permission', 64);
            $table->timestamps();
            $table->unique(['user_id', 'permission']);
        });
        Schema::create('platform_admin_audit_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('subject_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('reason', 500);
            $table->string('correlation_id', 100)->nullable();
            $table->timestampTz('created_at');
            $table->index(['subject_user_id', 'created_at']);
        });
        DB::unprepared("CREATE OR REPLACE FUNCTION reject_platform_audit_mutation() RETURNS trigger LANGUAGE plpgsql AS 'BEGIN RAISE EXCEPTION ''platform audit logs are append only''; END;'");
        DB::unprepared('DROP TRIGGER IF EXISTS platform_admin_audit_logs_immutable ON platform_admin_audit_logs');
        DB::unprepared('CREATE TRIGGER platform_admin_audit_logs_immutable BEFORE UPDATE OR DELETE ON platform_admin_audit_logs FOR EACH ROW EXECUTE FUNCTION reject_platform_audit_mutation()');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS platform_admin_audit_logs_immutable ON platform_admin_audit_logs');
        DB::unprepared('DROP FUNCTION IF EXISTS reject_platform_audit_mutation()');
        Schema::dropIfExists('platform_admin_audit_logs');
        Schema::dropIfExists('platform_user_permissions');
        Schema::dropIfExists('platform_access_mutexes');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('platform_role');
        });
    }
};
