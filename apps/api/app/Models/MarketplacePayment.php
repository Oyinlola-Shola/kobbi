<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'buyer_user_id', 'idempotency_key', 'reference', 'account_reference', 'checkout_reference',
    'charge_reference', 'redirect_url', 'status', 'verified_at'])]
final class MarketplacePayment extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'verified_at' => 'immutable_datetime'];
    }
}
