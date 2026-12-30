<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignUuid('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->string('idempotency_key', 64);
            $table->string('reference', 100)->unique();
            $table->string('account_reference', 120);
            $table->string('checkout_reference', 120)->nullable()->unique();
            $table->string('charge_reference', 120)->nullable();
            $table->text('redirect_url')->nullable();
            $table->string('status', 24);
            $table->timestampTz('verified_at')->nullable();
            $table->timestampsTz();
            $table->unique(['buyer_user_id', 'idempotency_key']);
            $table->unique(['account_reference', 'charge_reference']);
        });
        Schema::create('order_escrows', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignUuid('payment_id')->unique()->constrained('marketplace_payments')->restrictOnDelete();
            $table->foreignUuid('ledger_transaction_id')->constrained('ledger_transactions')->restrictOnDelete();
            $table->bigInteger('locked_minor');
            $table->string('currency', 3);
            $table->string('status', 24)->default('held');
            $table->timestampTz('fee_settled_at')->nullable();
            $table->timestampTz('released_at')->nullable();
            $table->timestampsTz();
        });
        Schema::create('payment_webhook_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('provider_event_id', 120)->unique();
            $table->string('type', 80);
            $table->string('account_reference', 120)->nullable();
            $table->string('checkout_reference', 120)->nullable();
            $table->string('charge_reference', 120)->nullable();
            $table->string('status', 24)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestampTz('next_attempt_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'next_attempt_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('order_escrows');
        Schema::dropIfExists('marketplace_payments');
    }
};
