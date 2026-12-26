<?php

declare(strict_types=1);

namespace App\Services\Conversations\Commands;

use App\Interfaces\ConversationSupportRepositoryInterface;
use App\Models\User;

final readonly class NoteSupportConversationCommand
{
    public function __construct(private ConversationSupportRepositoryInterface $repository) {}

    public function noteSupportConversation(User $user, string $conversationId, string $reason): array
    {
        return $this->repository->note($user, $conversationId, $reason);
    }
}
