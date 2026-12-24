<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['conversation_id', 'sender_user_id', 'body', 'created_at'])]
final class ConversationMessage extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;
}
