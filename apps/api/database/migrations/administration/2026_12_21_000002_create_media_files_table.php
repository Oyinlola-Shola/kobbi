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
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('uploaded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('purpose', 32);
            $table->string('status', 16);
            $table->string('visibility', 16);
            $table->string('original_file_name', 255);
            $table->string('object_key', 512)->unique();
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('expected_size_bytes');
            $table->unsignedBigInteger('actual_size_bytes')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
            $table->unique(['id', 'store_id']);
            $table->index(['store_id', 'purpose', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
