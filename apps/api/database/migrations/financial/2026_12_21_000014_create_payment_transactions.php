<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('store_id');
            $table->string('provider_reference')->unique();
            $table->string('status', 32);
            $table->bigInteger('amount_minor');
            $table->char('currency', 3);
            $table->timestamps();
            $table->foreign(['order_id', 'store_id'])->references(['id', 'store_id'])->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
