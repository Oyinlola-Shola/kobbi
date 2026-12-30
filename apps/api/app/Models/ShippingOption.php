<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['store_id', 'name', 'country_code', 'price_minor', 'currency', 'active'])]
final class ShippingOption extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['price_minor' => 'integer', 'active' => 'boolean'];
    }
}
