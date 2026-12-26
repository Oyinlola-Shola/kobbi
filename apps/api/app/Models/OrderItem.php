<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'store_id', 'product_id', 'variant_id', 'reservation_id', 'product_name', 'variant_name',
    'sku', 'unit_price_minor', 'quantity', 'currency'])]
final class OrderItem extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['unit_price_minor' => 'integer', 'quantity' => 'integer'];
    }
}
