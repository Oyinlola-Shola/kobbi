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
        Schema::create('store_withdrawals', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('idempotency_key', 64);
            $table->string('fingerprint', 64);
            $table->string('reference', 100)->unique();
            $table->string('account_reference', 120);
            $table->string('destination_reference', 120);
            $table->string('currency', 3);
            $table->bigInteger('amount_minor');
            $table->bigInteger('reserved_minor');
            $table->bigInteger('fee_minor')->nullable();
            $table->string('status', 24);
            $table->string('provider_reference', 120)->nullable();
            $table->foreignUuid('reservation_transaction_id')->constrained('ledger_transactions')->restrictOnDelete();
            $table->foreignUuid('settlement_transaction_id')->nullable()->constrained('ledger_transactions')->restrictOnDelete();
            $table->timestampsTz();
            $table->unique(['store_id', 'idempotency_key']);
            $table->index(['status', 'updated_at']);
            $table->index(['store_id', 'created_at', 'id']);
        });
        DB::statement('ALTER TABLE store_withdrawals ADD CONSTRAINT withdrawal_amounts_valid CHECK (amount_minor > 0 AND reserved_minor >= amount_minor AND (fee_minor IS NULL OR fee_minor >= 0))');
    }

    public function down(): void
    {
        Schema::dropIfExists('store_withdrawals');
    }
};
