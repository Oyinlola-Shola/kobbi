<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CollectionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['store_id', 'name', 'slug', 'description', 'status'])]
final class Collection extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['status' => CollectionStatus::class];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'collection_products', 'collection_id', 'product_id')
            ->withPivot(['id', 'store_id', 'sort_order']);
    }
}
