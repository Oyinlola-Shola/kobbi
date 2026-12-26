<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LedgerEntrySide;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['transaction_id', 'account_id', 'currency', 'side', 'amount_minor'])]
final class LedgerEntry extends Model
{
    use HasUuids;

    public $timestamps = false;

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(LedgerTransaction::class, 'transaction_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'account_id');
    }

    protected function casts(): array
    {
        return ['side' => LedgerEntrySide::class, 'amount_minor' => 'integer'];
    }
}
