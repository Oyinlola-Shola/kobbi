<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['actor_user_id', 'subject_user_id', 'action', 'reason', 'correlation_id', 'created_at'])]
final class PlatformAdminAuditLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;
}
