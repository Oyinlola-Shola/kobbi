<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StoreMemberStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['store_id', 'user_id', 'role', 'status'])]
final class StoreMember extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'status' => StoreMemberStatus::class,
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
