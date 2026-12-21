<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['store_id', 'name', 'slug', 'description', 'price_minor', 'compare_at_minor', 'currency', 'status'])]
final class Product extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['status' => ProductStatus::class, 'price_minor' => 'integer', 'compare_at_minor' => 'integer'];
    }
}
