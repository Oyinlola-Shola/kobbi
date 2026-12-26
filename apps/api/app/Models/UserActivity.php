<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserActivityType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'type', 'subject_id', 'created_at'])]
final class UserActivity extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['type' => UserActivityType::class];
    }
}
