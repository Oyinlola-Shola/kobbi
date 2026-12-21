<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escrow_records', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->unique();
            $table->uuid('store_id');
            $table->foreignUuid('payment_id')->unique()->constrained('payment_transactions')->restrictOnDelete();
            $table->foreignUuid('ledger_transaction_id')->unique()->constrained('ledger_transactions')->restrictOnDelete();
            $table->bigInteger('gross_minor');
            $table->bigInteger('commission_minor');
            $table->char('currency', 3);
            $table->string('status', 32);
            $table->timestamp('created_at');
            $table->foreign(['order_id', 'store_id'])->references(['id', 'store_id'])->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escrow_records');
    }
};
