<?php

declare(strict_types=1);

namespace App\Services\Conversations\Commands;

use App\Interfaces\ConversationSupportRepositoryInterface;
use App\Models\User;

final readonly class BlockConversationCommand
{
    public function __construct(private ConversationSupportRepositoryInterface $repository) {}

    public function blockConversation(User $user, string $conversationId): array
    {
        return $this->repository->block($user, $conversationId);
    }
}
