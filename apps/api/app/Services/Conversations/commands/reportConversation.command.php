<?php

declare(strict_types=1);

namespace App\Services\Conversations\Commands;

use App\Interfaces\ConversationSupportRepositoryInterface;
use App\Models\User;

final readonly class ReportConversationCommand
{
    public function __construct(private ConversationSupportRepositoryInterface $repository) {}

    public function reportConversation(User $user, string $conversationId, ?string $messageId, string $reason): array
    {
        return $this->repository->report($user, $conversationId, $messageId, $reason);
    }
}
