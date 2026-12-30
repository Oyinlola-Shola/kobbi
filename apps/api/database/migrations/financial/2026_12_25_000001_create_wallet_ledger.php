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
        Schema::create('wallets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->restrictOnDelete();
            $table->string('currency', 3);
            $table->timestampsTz();
            $table->unique(['store_id', 'currency']);
            $table->unique(['id', 'currency']);
        });
        Schema::create('ledger_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('wallet_id')->nullable();
            $table->string('type', 40);
            $table->string('currency', 3);
            $table->timestampTz('created_at');
            $table->foreign(['wallet_id', 'currency'])->references(['id', 'currency'])->on('wallets')->restrictOnDelete();
            $table->unique(['id', 'currency']);
        });
        DB::statement("ALTER TABLE ledger_accounts ADD CONSTRAINT ledger_account_type_valid CHECK (
            (wallet_id IS NOT NULL AND type IN ('provider_clearing', 'store_locked', 'store_withdrawable', 'store_withdrawal_pending', 'store_processing_fees', 'dispute_hold', 'advertising_prepaid'))
            OR (wallet_id IS NULL AND type IN ('platform_commission', 'platform_fee_advances', 'buyer_refund_payable', 'platform_advertising_revenue', 'manual_adjustment'))
        )");
        DB::statement('CREATE UNIQUE INDEX ledger_store_account_unique ON ledger_accounts (wallet_id, type) WHERE wallet_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX ledger_platform_account_unique ON ledger_accounts (currency, type) WHERE wallet_id IS NULL');
        Schema::create('ledger_transactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('reference', 160)->unique();
            $table->string('idempotency_key', 64)->unique();
            $table->string('fingerprint', 64);
            $table->string('currency', 3);
            $table->uuid('reverses_transaction_id')->nullable()->unique();
            $table->timestampTz('created_at');
            $table->timestampTz('posted_at')->nullable();
            $table->unique(['id', 'currency']);
        });
        Schema::table('ledger_transactions', function (Blueprint $table): void {
            $table->foreign('reverses_transaction_id')->references('id')->on('ledger_transactions')->restrictOnDelete();
        });
        Schema::create('ledger_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('transaction_id');
            $table->uuid('account_id');
            $table->string('currency', 3);
            $table->string('side', 6);
            $table->bigInteger('amount_minor');
            $table->foreign(['transaction_id', 'currency'])->references(['id', 'currency'])->on('ledger_transactions')->restrictOnDelete();
            $table->foreign(['account_id', 'currency'])->references(['id', 'currency'])->on('ledger_accounts')->restrictOnDelete();
            $table->index(['account_id', 'transaction_id']);
        });
        DB::statement("ALTER TABLE ledger_entries ADD CONSTRAINT ledger_entry_valid CHECK (amount_minor > 0 AND side IN ('debit', 'credit'))");
        $this->installGuards();
    }

    private function installGuards(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION guard_ledger_account() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Ledger accounts are immutable';
END;
$$;
CREATE TRIGGER ledger_accounts_immutable BEFORE UPDATE OR DELETE ON ledger_accounts
FOR EACH ROW EXECUTE FUNCTION guard_ledger_account();
CREATE OR REPLACE FUNCTION guard_ledger_transaction() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'UPDATE' AND OLD.posted_at IS NULL AND NEW.posted_at IS NOT NULL
        AND (to_jsonb(NEW) - 'posted_at') = (to_jsonb(OLD) - 'posted_at') THEN
        RETURN NEW;
    END IF;
    RAISE EXCEPTION 'Ledger transactions are immutable';
END;
$$;
CREATE TRIGGER ledger_transactions_immutable BEFORE UPDATE OR DELETE ON ledger_transactions
FOR EACH ROW EXECUTE FUNCTION guard_ledger_transaction();
CREATE OR REPLACE FUNCTION guard_ledger_entry() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE sealed timestamptz;
BEGIN
    IF TG_OP <> 'INSERT' THEN
        RAISE EXCEPTION 'Ledger entries are immutable';
    END IF;
    SELECT posted_at INTO sealed FROM ledger_transactions WHERE id = NEW.transaction_id FOR UPDATE;
    IF sealed IS NOT NULL THEN
        RAISE EXCEPTION 'Posted transactions cannot receive entries';
    END IF;
    PERFORM id FROM ledger_accounts WHERE id = NEW.account_id FOR UPDATE;
    RETURN NEW;
END;
$$;
CREATE TRIGGER ledger_entries_immutable BEFORE INSERT OR UPDATE OR DELETE ON ledger_entries
FOR EACH ROW EXECUTE FUNCTION guard_ledger_entry();
CREATE OR REPLACE FUNCTION validate_ledger_transaction() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE net numeric; entries_count bigint; sealed timestamptz;
BEGIN
    SELECT posted_at INTO sealed FROM ledger_transactions WHERE id = NEW.id;
    SELECT count(*), coalesce(sum(CASE WHEN side = 'credit' THEN amount_minor ELSE -amount_minor END), 0)
        INTO entries_count, net FROM ledger_entries WHERE transaction_id = NEW.id;
    IF sealed IS NULL OR entries_count < 2 OR net <> 0 THEN
        RAISE EXCEPTION 'Ledger transaction must be sealed and balanced';
    END IF;
    IF EXISTS (
        SELECT 1 FROM ledger_accounts a
        JOIN ledger_entries affected ON affected.account_id = a.id AND affected.transaction_id = NEW.id
        JOIN ledger_entries e ON e.account_id = a.id
        WHERE a.type IN ('store_locked', 'store_withdrawable', 'store_withdrawal_pending', 'dispute_hold', 'advertising_prepaid')
        GROUP BY a.id
        HAVING sum(CASE WHEN e.side = 'credit' THEN e.amount_minor ELSE -e.amount_minor END) < 0
    ) THEN
        RAISE EXCEPTION 'Protected ledger balance cannot be negative';
    END IF;
    RETURN NULL;
END;
$$;
CREATE CONSTRAINT TRIGGER ledger_transaction_balanced AFTER INSERT OR UPDATE ON ledger_transactions
DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION validate_ledger_transaction();
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('ledger_transactions');
        Schema::dropIfExists('ledger_accounts');
        Schema::dropIfExists('wallets');
        DB::unprepared('DROP FUNCTION IF EXISTS validate_ledger_transaction(), guard_ledger_entry(), guard_ledger_transaction(), guard_ledger_account()');
    }
};
