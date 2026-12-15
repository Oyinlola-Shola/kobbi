<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_verification_submissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('submitted_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('pending_review');
            $table->string('review_reason', 500)->nullable();
            $table->timestampTz('submitted_at');
            $table->timestampTz('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['id', 'store_id']);
            $table->index(['status', 'submitted_at']);
            $table->index(['store_id', 'submitted_at']);
        });

        Schema::create('store_verification_submission_media', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('submission_id');
            $table->uuid('media_file_id');
            $table->timestampTz('created_at');
            $table->unique(['submission_id', 'media_file_id']);
            $table->foreign(['submission_id', 'store_id'])->references(['id', 'store_id'])
                ->on('store_verification_submissions')->cascadeOnDelete();
            $table->foreign(['media_file_id', 'store_id'])->references(['id', 'store_id'])
                ->on('media_files')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_verification_submission_media');
        Schema::dropIfExists('store_verification_submissions');
    }
};
