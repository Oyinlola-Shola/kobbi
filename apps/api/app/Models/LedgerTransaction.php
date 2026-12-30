<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reference', 'idempotency_key', 'fingerprint', 'currency', 'reverses_transaction_id', 'created_at', 'posted_at'])]
final class LedgerTransaction extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['posted_at' => 'immutable_datetime'];
    }
}
