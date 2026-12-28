<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['conversation_id', 'user_id', 'message_id'])]
final class ConversationDeliveryCursor extends Model
{
    use HasUuids;
}
