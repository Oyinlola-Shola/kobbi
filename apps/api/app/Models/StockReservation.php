<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StockReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['store_id', 'inventory_item_id', 'reservation_key', 'quantity', 'status', 'expires_at', 'resolved_at'])]
final class StockReservation extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer', 'status' => StockReservationStatus::class,
            'expires_at' => 'immutable_datetime', 'resolved_at' => 'immutable_datetime',
        ];
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
