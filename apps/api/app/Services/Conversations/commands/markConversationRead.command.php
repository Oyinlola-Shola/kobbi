<?php

declare(strict_types=1);

namespace App\Services\Conversations\Commands;

use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Models\User;
use App\Models\ConversationReadCursor;

final readonly class MarkConversationReadCommand
{
    public function __construct(private ConversationMessageRepositoryInterface $repository) {}

    public function markConversationRead(User $user, string $conversationId, string $messageId): ConversationReadCursor
    {
        return $this->repository->markRead($user, $conversationId, $messageId);
    }
}
