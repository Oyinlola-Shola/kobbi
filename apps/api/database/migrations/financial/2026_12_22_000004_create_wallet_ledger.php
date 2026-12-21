<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->char('currency', 3);
            $table->timestamps();
            $table->unique(['store_id', 'currency']);
        });
        Schema::create('ledger_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('account_key')->unique();
            $table->foreignUuid('wallet_id')->nullable()->constrained('wallets')->restrictOnDelete();
            $table->string('type', 64);
            $table->char('currency', 3);
            $table->timestamp('created_at');
        });
        Schema::create('ledger_transactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->string('reference')->unique();
            $table->string('idempotency_key')->unique();
            $table->string('request_hash', 64);
            $table->string('type', 64);
            $table->char('currency', 3);
            $table->timestamp('created_at');
        });
        Schema::create('ledger_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('transaction_id')->constrained('ledger_transactions')->restrictOnDelete();
            $table->foreignUuid('account_id')->constrained('ledger_accounts')->restrictOnDelete();
            $table->string('direction', 8);
            $table->bigInteger('amount_minor');
            $table->timestamp('created_at');
            $table->index(['account_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('ledger_transactions');
        Schema::dropIfExists('ledger_accounts');
        Schema::dropIfExists('wallets');
    }
};
