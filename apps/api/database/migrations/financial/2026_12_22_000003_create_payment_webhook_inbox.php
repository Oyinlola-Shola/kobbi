<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhook_inbox', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('provider', 32);
            $table->string('provider_event_id');
            $table->string('event_type');
            $table->string('connected_account_reference')->nullable();
            $table->timestamp('occurred_at');
            $table->text('encrypted_payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('created_at');
            $table->unique(['provider', 'provider_event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_inbox');
    }
};
