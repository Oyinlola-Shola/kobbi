<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductVariantStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['store_id', 'product_id', 'name', 'sku', 'price_minor', 'compare_at_price_minor', 'currency', 'is_default', 'status'])]
final class ProductVariant extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'price_minor' => 'integer', 'compare_at_price_minor' => 'integer', 'is_default' => 'boolean',
            'status' => ProductVariantStatus::class,
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inventoryItem(): HasOne
    {
        return $this->hasOne(InventoryItem::class);
    }
}
