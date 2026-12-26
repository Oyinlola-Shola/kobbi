<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InboxNotificationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'type', 'subject_id', 'read_at'])]
final class InboxNotification extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['type' => InboxNotificationType::class, 'read_at' => 'immutable_datetime'];
    }
}
