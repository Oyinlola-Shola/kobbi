<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['conversation_id', 'sender_user_id', 'body', 'created_at', 'sequence', 'client_message_id', 'sender_display_name'])]
final class ConversationMessage extends Model
{
    use HasUuids;

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(StoreConversation::class, 'conversation_id');
    }

    protected function casts(): array
    {
        return ['sequence' => 'integer'];
    }

    public const UPDATED_AT = null;
}
