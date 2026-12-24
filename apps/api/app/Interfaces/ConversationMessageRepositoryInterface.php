<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\ConversationMessage;
use App\Models\ConversationReadCursor;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface ConversationMessageRepositoryInterface
{
    public function listMessages(User $user, string $conversationId, int $perPage): CursorPaginator;

    public function sendMessage(User $user, string $conversationId, string $body): ConversationMessage;

    public function markRead(User $user, string $conversationId, string $messageId): ConversationReadCursor;
}
