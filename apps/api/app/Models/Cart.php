<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'store_id'])]
final class Cart extends Model
{
    use HasUuids;

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }
}
