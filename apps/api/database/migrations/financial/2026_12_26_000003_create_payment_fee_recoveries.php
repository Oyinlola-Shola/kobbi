<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payment_fee_recoveries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('payment_id')->unique();
            $table->foreign('payment_id')->references('id')->on('marketplace_payments');
            $table->string('reference', 100)->unique();
            $table->bigInteger('amount_minor');
            $table->string('currency', 3);
            $table->string('status', 20);
            $table->string('provider_reference')->nullable();
            $table->uuid('advance_transaction_id');
            $table->foreign('advance_transaction_id')->references('id')->on('ledger_transactions');
            $table->uuid('recovery_transaction_id')->nullable();
            $table->foreign('recovery_transaction_id')->references('id')->on('ledger_transactions');
            $table->timestampsTz();
        });
        DB::statement('ALTER TABLE payment_fee_recoveries ADD CHECK (amount_minor > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_fee_recoveries');
    }
};
