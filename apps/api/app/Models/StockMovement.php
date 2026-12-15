<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['store_id', 'inventory_item_id', 'user_id', 'movement_type', 'quantity_change', 'reason', 'reference', 'created_at'])]
final class StockMovement extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['movement_type' => StockMovementType::class, 'quantity_change' => 'integer'];
    }

    public const UPDATED_AT = null;
}
