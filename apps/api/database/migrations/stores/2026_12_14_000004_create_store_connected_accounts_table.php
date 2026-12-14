<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_connected_accounts', function (Blueprint $table): void {
            $table->foreignUuid('store_id')->primary()->constrained('stores')->cascadeOnDelete();
            $table->string('provisioning_status', 32);
            $table->string('provider_account_reference')->nullable()->unique();
            $table->string('idempotency_key')->unique();
            $table->string('contact_email');
            $table->string('display_name');
            $table->string('country', 2);
            $table->timestamp('payout_setup_attempted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_connected_accounts');
    }
};
