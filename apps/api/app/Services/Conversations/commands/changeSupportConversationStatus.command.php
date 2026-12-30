<?php

declare(strict_types=1);

namespace App\Services\Conversations\Commands;

use App\Enums\ConversationSupportStatus;
use App\Interfaces\ConversationSupportRepositoryInterface;
use App\Models\User;

final readonly class ChangeSupportConversationStatusCommand
{
    public function __construct(private ConversationSupportRepositoryInterface $repository) {}

    public function changeSupportConversationStatus(User $user, string $conversationId, ConversationSupportStatus $status, string $reason): array
    {
        return $this->repository->changeStatus($user, $conversationId, $status, $reason);
    }
}
