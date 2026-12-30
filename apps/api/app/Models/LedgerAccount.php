<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LedgerAccountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['wallet_id', 'type', 'currency', 'created_at'])]
final class LedgerAccount extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['type' => LedgerAccountType::class];
    }
}
