<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_webhook_inbox', function (Blueprint $table): void {
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('retry_after')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment_webhook_inbox', function (Blueprint $table): void {
            $table->dropColumn(['attempts', 'retry_after']);
        });
    }
};
