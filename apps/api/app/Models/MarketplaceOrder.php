<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['store_id', 'buyer_user_id', 'cart_id', 'shipping_option_id', 'idempotency_key', 'fingerprint', 'status',
    'currency', 'subtotal_minor', 'shipping_minor', 'commission_minor', 'commission_basis_points', 'total_minor',
    'address_snapshot', 'shipping_name', 'expires_at'])]
final class MarketplaceOrder extends Model
{
    use HasUuids;

    protected $table = 'orders';

    protected function casts(): array
    {
        return ['status' => OrderStatus::class, 'address_snapshot' => 'array', 'expires_at' => 'immutable_datetime',
            'subtotal_minor' => 'integer', 'shipping_minor' => 'integer', 'commission_minor' => 'integer',
            'commission_basis_points' => 'integer', 'total_minor' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }
}
