<?php

declare(strict_types=1);

use App\Constants\StoreAppearanceDefaults;
use App\Constants\StoreSlugLimits;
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
            $table->string('slug', StoreSlugLimits::MAXIMUM_LENGTH)->nullable()->unique();
            $table->string('theme_template', 32)->default(StoreAppearanceDefaults::THEME_TEMPLATE->value);
            $table->string('color_theme', 32)->default(StoreAppearanceDefaults::COLOR_THEME->value);
        });

        $used = [];
        foreach (DB::table('stores')->orderBy('created_at')->orderBy('id')->get(['id', 'name']) as $store) {
            $base = Str::limit(Str::slug($store->name) ?: StoreSlugLimits::FALLBACK, StoreSlugLimits::MAXIMUM_LENGTH, '');
            $slug = $base;
            $suffix = 2;
            while (isset($used[$slug])) {
                $tail = '-'.$suffix++;
                $slug = Str::limit($base, StoreSlugLimits::MAXIMUM_LENGTH - strlen($tail), '').$tail;
            }
            $used[$slug] = true;
            DB::table('stores')->where('id', $store->id)->update(['slug' => $slug]);
        }

        Schema::table('stores', function (Blueprint $table): void {
            $table->string('slug', StoreSlugLimits::MAXIMUM_LENGTH)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'theme_template', 'color_theme']);
        });
    }
};
