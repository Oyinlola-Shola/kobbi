<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table): void {
            $table->string('slug', 180)->nullable()->after('name');
        });

        $usedSlugs = [];
        foreach (DB::table('stores')->orderBy('id')->get(['id', 'name']) as $store) {
            $base = Str::limit(Str::slug($store->name) ?: 'store', 170, '');
            $slug = $base;
            for ($suffix = 2; in_array($slug, $usedSlugs, true); $suffix++) {
                $slug = Str::limit($base, 170 - strlen((string) $suffix), '').'-'.$suffix;
            }
            $usedSlugs[] = $slug;
            DB::table('stores')->where('id', $store->id)->update(['slug' => $slug]);
        }

        Schema::table('stores', function (Blueprint $table): void {
            $table->string('slug', 180)->nullable(false)->change();
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
