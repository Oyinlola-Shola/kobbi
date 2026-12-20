<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('store_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('purpose', 48);
            $table->string('owner_type', 32);
            $table->uuid('owner_id');
            $table->string('object_key')->unique();
            $table->string('upload_object_key')->nullable()->unique();
            $table->string('visibility', 16);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('expected_size');
            $table->unsignedBigInteger('actual_size')->nullable();
            $table->string('status', 16)->default('pending');
            $table->timestampTz('expires_at');
            $table->timestampTz('uploaded_at')->nullable();
            $table->timestamps();
            $table->unique(['id', 'store_id']);
            $table->index(['store_id', 'purpose', 'status']);
            $table->index(['user_id', 'status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
