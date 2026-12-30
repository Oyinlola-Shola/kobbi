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
        Schema::create('platform_escrow_balance_snapshots', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('currency', 3);
            $table->bigInteger('held_minor');
            $table->bigInteger('available_minor')->nullable();
            $table->bigInteger('pending_minor')->nullable();
            $table->bigInteger('reserve_minor')->nullable();
            $table->string('status', 24);
            $table->timestampTz('created_at');
        });
        DB::statement('ALTER TABLE platform_escrow_balance_snapshots ADD COLUMN sequence BIGSERIAL UNIQUE');
        DB::statement('CREATE INDEX platform_escrow_snapshots_currency_sequence ON platform_escrow_balance_snapshots (currency, sequence DESC)');
        DB::statement("ALTER TABLE platform_escrow_balance_snapshots ADD CONSTRAINT platform_escrow_snapshot_status_check CHECK (status IN ('covered', 'settling', 'shortfall', 'unavailable') AND held_minor >= 0)");
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION guard_escrow_balance_snapshot() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Escrow balance snapshots are immutable';
END;
$$;
CREATE TRIGGER escrow_balance_snapshot_immutable BEFORE UPDATE OR DELETE ON platform_escrow_balance_snapshots
FOR EACH ROW EXECUTE FUNCTION guard_escrow_balance_snapshot();
SQL);
    }

    public function down(): void
    {
        if (DB::table('platform_escrow_balance_snapshots')->exists()) {
            throw new RuntimeException('Escrow balance history prevents rollback.');
        }
        Schema::dropIfExists('platform_escrow_balance_snapshots');
        DB::unprepared('DROP FUNCTION IF EXISTS guard_escrow_balance_snapshot()');
    }
};
