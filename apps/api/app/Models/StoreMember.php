<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['store_id', 'user_id', 'role', 'status', 'store_role_id'])]
final class StoreMember extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'role' => StoreMemberRole::class,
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
