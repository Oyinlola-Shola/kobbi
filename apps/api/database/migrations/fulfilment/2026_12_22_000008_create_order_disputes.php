<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_disputes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->unique();
            $table->uuid('store_id');
            $table->foreignUuid('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 32);
            $table->text('reason');
            $table->timestamp('created_at');
            $table->foreign(['order_id', 'store_id'])->references(['id', 'store_id'])->on('orders')->restrictOnDelete();
        });
        Schema::create('order_dispute_evidence', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('dispute_id')->constrained('order_disputes')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_dispute_evidence');
        Schema::dropIfExists('order_disputes');
    }
};
