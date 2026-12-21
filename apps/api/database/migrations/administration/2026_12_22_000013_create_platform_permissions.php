<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_user_permissions', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('permission', 64);
            $table->timestamp('created_at');
            $table->primary(['user_id', 'permission']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_user_permissions');
    }
};
