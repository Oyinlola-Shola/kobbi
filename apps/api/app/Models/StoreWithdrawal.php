<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\WithdrawalStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['store_id', 'requested_by', 'idempotency_key', 'fingerprint', 'reference', 'account_reference',
    'destination_reference', 'currency', 'amount_minor', 'reserved_minor', 'status', 'reservation_transaction_id',
    'settlement_transaction_id', 'provider_reference', 'fee_minor', 'fee_collector'])]
final class StoreWithdrawal extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['status' => WithdrawalStatus::class, 'amount_minor' => 'integer', 'reserved_minor' => 'integer', 'fee_minor' => 'integer'];
    }
}
