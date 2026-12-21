<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->bigInteger('commission_minor')->default(0);
            $table->string('checkout_reference')->nullable()->unique();
            $table->text('redirect_url')->nullable();
            $table->timestamp('checkout_expires_at')->nullable();
            $table->unique('order_id');
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->dropUnique(['order_id']);
            $table->dropUnique(['checkout_reference']);
            $table->dropColumn(['commission_minor', 'checkout_reference', 'redirect_url', 'checkout_expires_at']);
        });
    }
};
