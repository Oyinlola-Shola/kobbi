<?php

declare(strict_types=1);

namespace App\Services\Conversations\Commands;

use App\Interfaces\ConversationSupportRepositoryInterface;
use App\Models\User;

final readonly class AssignSupportConversationCommand
{
    public function __construct(private ConversationSupportRepositoryInterface $repository) {}

    public function assignSupportConversation(User $user, string $conversationId, string $assigneeId, string $reason): array
    {
        return $this->repository->assign($user, $conversationId, $assigneeId, $reason);
    }
}
