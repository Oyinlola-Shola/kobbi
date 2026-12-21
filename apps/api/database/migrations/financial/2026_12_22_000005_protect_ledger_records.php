<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared("CREATE FUNCTION kobbi_reject_ledger_mutation() RETURNS trigger LANGUAGE plpgsql AS \$\$ BEGIN RAISE EXCEPTION 'Ledger records are immutable'; END; \$\$");
            foreach (['ledger_accounts', 'ledger_transactions', 'ledger_entries'] as $table) {
                DB::unprepared("CREATE TRIGGER immutable_{$table} BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION kobbi_reject_ledger_mutation()");
            }
        }
        if (DB::getDriverName() === 'sqlite') {
            foreach (['ledger_accounts', 'ledger_transactions', 'ledger_entries'] as $table) {
                foreach (['UPDATE', 'DELETE'] as $operation) {
                    DB::unprepared("CREATE TRIGGER immutable_{$table}_{$operation} BEFORE {$operation} ON {$table} BEGIN SELECT RAISE(ABORT, 'Ledger records are immutable'); END");
                }
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach (['ledger_accounts', 'ledger_transactions', 'ledger_entries'] as $table) {
                DB::unprepared("DROP TRIGGER IF EXISTS immutable_{$table} ON {$table}");
            }
            DB::unprepared('DROP FUNCTION IF EXISTS kobbi_reject_ledger_mutation()');
        }
        if (DB::getDriverName() === 'sqlite') {
            foreach (['ledger_accounts', 'ledger_transactions', 'ledger_entries'] as $table) {
                foreach (['UPDATE', 'DELETE'] as $operation) {
                    DB::unprepared("DROP TRIGGER IF EXISTS immutable_{$table}_{$operation}");
                }
            }
        }
    }
};
