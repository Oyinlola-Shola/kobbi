<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_webhook_events', function (Blueprint $table): void {
            $table->string('dispute_reference', 128)->nullable()->index();
            $table->string('verified_dispute_status', 32)->nullable();
            $table->timestampTz('dispute_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment_webhook_events', function (Blueprint $table): void {
            $table->dropIndex(['dispute_reference']);
            $table->dropColumn(['dispute_reference', 'verified_dispute_status', 'dispute_updated_at']);
        });
    }
};
