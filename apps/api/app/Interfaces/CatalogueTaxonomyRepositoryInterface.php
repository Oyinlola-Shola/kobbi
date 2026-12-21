<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;

interface CatalogueTaxonomyRepositoryInterface
{
    public function listActiveCategories(): array;

    public function listActiveBrands(): array;

    public function listAttributes(): array;

    public function createTaxonomy(User $administrator, string $type, string $name, ?string $parentId, string $reason): array;

    public function updateTaxonomy(User $administrator, string $type, string $taxonomyId, array $changes, string $reason): array;
}
