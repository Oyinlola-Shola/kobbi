<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['store_id', 'currency'])]
final class Wallet extends Model
{
    use HasUuids;

    public function accounts(): HasMany
    {
        return $this->hasMany(LedgerAccount::class);
    }

    public const UPDATED_AT = null;
}
