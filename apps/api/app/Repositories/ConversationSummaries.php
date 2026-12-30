<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\StoreConversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class ConversationSummaries
{
    public static function forUser(User $user): Builder
    {
        return StoreConversation::query()->with(['store.owner', 'customer'])->withCount([
            'messages as unread_count' => fn ($messages) => $messages->where('sender_user_id', '!=', $user->id)
                ->where('sequence', '>', function ($cursor) use ($user): void {
                    $cursor->selectRaw('coalesce(max(cm.sequence), 0)')->from('conversation_read_cursors as rc')
                        ->join('conversation_messages as cm', 'cm.id', '=', 'rc.message_id')
                        ->whereColumn('rc.conversation_id', 'conversation_messages.conversation_id')->where('rc.user_id', $user->id);
                }),
        ]);
    }
}
