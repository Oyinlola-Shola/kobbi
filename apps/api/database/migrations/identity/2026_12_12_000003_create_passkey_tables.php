<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passkeys', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('credential_id', 64)->unique();
            $table->text('record');
            $table->string('label', 100);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
        Schema::create('passkey_challenges', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('purpose', 20);
            $table->foreignUuid('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('binding', 64)->nullable();
            $table->text('options');
            $table->timestamp('expires_at')->index();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passkey_challenges');
        Schema::dropIfExists('passkeys');
    }
};
