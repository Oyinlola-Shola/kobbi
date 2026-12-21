<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\CatalogueTaxonomyRepositoryInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\PlatformAdminAuditLog;
use App\Models\ProductAttribute;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EloquentCatalogueTaxonomyRepository implements CatalogueTaxonomyRepositoryInterface
{
    public function listActiveCategories(): array
    {
        return Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'parent_id', 'name', 'slug'])
            ->map(fn (Category $category): array => [
                'id' => $category->id, 'parentId' => $category->parent_id,
                'name' => $category->name, 'slug' => $category->slug,
            ])->all();
    }

    public function listActiveBrands(): array
    {
        return Brand::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug'])
            ->map(fn (Brand $brand): array => ['id' => $brand->id, 'name' => $brand->name, 'slug' => $brand->slug])->all();
    }

    public function listAttributes(): array
    {
        return ProductAttribute::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'key'])
            ->map(fn (ProductAttribute $attribute): array => [
                'id' => $attribute->id, 'name' => $attribute->name, 'key' => $attribute->key,
            ])->all();
    }

    public function createTaxonomy(User $administrator, string $type, string $name, ?string $parentId, string $reason): array
    {
        return DB::transaction(function () use ($administrator, $type, $name, $parentId, $reason): array {
            $name = trim($name);
            $slug = $this->uniqueSlug($name, $type === 'attribute' ? 80 : 140);
            $record = match ($type) {
                'category' => $this->createCategory($name, $slug, $parentId),
                'brand' => Brand::query()->create(['name' => $name, 'slug' => $slug, 'is_active' => true]),
                'attribute' => ProductAttribute::query()->create(['name' => $name, 'key' => $slug]),
                default => throw ValidationException::withMessages(['type' => ValidationErrorMessage::CATALOGUE_TAXONOMY_TYPE_INVALID]),
            };
            PlatformAdminAuditLog::query()->create([
                'actor_user_id' => $administrator->id, 'subject_user_id' => null,
                'action' => 'catalogue.taxonomy.created:'.$type.':'.$record->id,
                'reason' => trim($reason), 'correlation_id' => request()->header('X-Correlation-ID'),
                'created_at' => now(),
            ]);
            return ['id' => $record->id, 'type' => $type, 'name' => $record->name,
                'slug' => $type === 'attribute' ? null : $record->slug,
                'key' => $type === 'attribute' ? $record->key : null,
                'parentId' => $type === 'category' ? $record->parent_id : null];
        });
    }

    public function updateTaxonomy(User $administrator, string $type, string $taxonomyId, array $changes, string $reason): array
    {
        return DB::transaction(function () use ($administrator, $type, $taxonomyId, $changes, $reason): array {
            $taxonomy = match ($type) {
                'category' => Category::query()->whereKey($taxonomyId)->lockForUpdate()->firstOrFail(),
                'brand' => Brand::query()->whereKey($taxonomyId)->lockForUpdate()->firstOrFail(),
                'attribute' => ProductAttribute::query()->whereKey($taxonomyId)->lockForUpdate()->firstOrFail(),
                default => throw ValidationException::withMessages(['type' => ValidationErrorMessage::CATALOGUE_TAXONOMY_TYPE_INVALID]),
            };
            if (array_key_exists('isActive', $changes) && $type === 'category' && ! $changes['isActive']
                && $taxonomy->children()->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['isActive' => ValidationErrorMessage::DEACTIVATE_ACTIVE_CHILD_CATEGORIES_FIRST]);
            }
            $taxonomy->forceFill(array_filter([
                'name' => $changes['name'] ?? null,
                'is_active' => $changes['isActive'] ?? null,
            ], fn ($value): bool => $value !== null))->save();
            PlatformAdminAuditLog::query()->create([
                'actor_user_id' => $administrator->id, 'subject_user_id' => null,
                'action' => 'catalogue.taxonomy.updated:'.$type.':'.$taxonomy->id,
                'reason' => trim($reason), 'correlation_id' => request()->header('X-Correlation-ID'),
                'created_at' => now(),
            ]);
            return ['id' => $taxonomy->id, 'type' => $type, 'name' => $taxonomy->name,
                'slug' => $type === 'category' || $type === 'brand' ? $taxonomy->slug : null,
                'key' => $type === 'attribute' ? $taxonomy->key : null,
                'isActive' => $taxonomy->is_active];
        });
    }

    private function createCategory(string $name, string $slug, ?string $parentId): Category
    {
        if ($parentId !== null && Category::query()->whereKey($parentId)->where('is_active', true)
            ->lockForUpdate()->first() === null) {
            throw ValidationException::withMessages(['parentId' => ValidationErrorMessage::THE_PARENT_CATEGORY_IS_UNAVAILABLE]);
        }
        return Category::query()->create([
            'parent_id' => $parentId, 'name' => $name, 'slug' => $slug, 'is_active' => true,
        ]);
    }

    private function uniqueSlug(string $name, int $maximumLength): string
    {
        $base = Str::limit(Str::slug($name) ?: 'catalogue-item', $maximumLength, '');
        $slug = $base;
        for ($suffix = 2; Category::query()->where('slug', $slug)->exists()
            || Brand::query()->where('slug', $slug)->exists()
            || ProductAttribute::query()->where('key', $slug)->exists(); $suffix++) {
            $suffixValue = '-'.$suffix;
            $slug = Str::limit($base, $maximumLength - mb_strlen($suffixValue), '').$suffixValue;
        }
        return $slug;
    }
}
