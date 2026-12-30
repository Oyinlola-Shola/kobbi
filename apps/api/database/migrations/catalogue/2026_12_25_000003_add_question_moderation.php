<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_questions', function (Blueprint $table): void {
            $table->string('status', 16)->default('approved');
            $table->index(['status', 'created_at']);
        });
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE product_questions ALTER COLUMN status SET DEFAULT 'pending'");
    }

    public function down(): void
    {
        Schema::table('product_questions', function (Blueprint $table): void {
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn('status');
        });
    }
};
