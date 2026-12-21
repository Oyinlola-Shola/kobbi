<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_receipts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->unique();
            $table->uuid('store_id');
            $table->foreignUuid('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at');
            $table->foreign(['order_id', 'store_id'])->references(['id', 'store_id'])->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_receipts');
    }
};
