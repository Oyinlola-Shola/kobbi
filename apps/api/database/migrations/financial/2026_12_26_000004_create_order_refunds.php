<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_refunds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->unique()->constrained('orders');
            $table->foreignUuid('dispute_id')->unique()->constrained('order_disputes');
            $table->foreignUuid('payment_id')->constrained('marketplace_payments');
            $table->foreignUuid('actor_user_id')->constrained('users');
            $table->text('reason');
            $table->bigInteger('amount_minor');
            $table->bigInteger('commission_minor');
            $table->string('currency', 3);
            $table->string('status', 32);
            $table->string('funding_reference')->nullable();
            $table->string('provider_reference')->nullable();
            $table->uuid('obligation_transaction_id');
            $table->foreign('obligation_transaction_id')->references('id')->on('ledger_transactions');
            $table->uuid('settlement_transaction_id')->nullable();
            $table->foreign('settlement_transaction_id')->references('id')->on('ledger_transactions');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_refunds');
    }
};
