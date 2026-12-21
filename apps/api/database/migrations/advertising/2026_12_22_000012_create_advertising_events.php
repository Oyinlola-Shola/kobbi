<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advertising_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('advertising_campaigns')->restrictOnDelete();
            $table->uuid('client_event_id');
            $table->string('type', 32);
            $table->string('placement', 32);
            $table->uuid('impression_id')->nullable();
            $table->timestamp('created_at');
            $table->unique(['campaign_id', 'client_event_id']);
            $table->foreign('impression_id')->references('id')->on('advertising_events')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advertising_events');
    }
};
