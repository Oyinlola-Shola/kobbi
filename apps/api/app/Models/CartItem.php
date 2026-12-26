<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cart_id', 'store_id', 'product_variant_id', 'quantity', 'price_at_add_minor', 'currency_at_add'])]
final class CartItem extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'price_at_add_minor' => 'integer'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
