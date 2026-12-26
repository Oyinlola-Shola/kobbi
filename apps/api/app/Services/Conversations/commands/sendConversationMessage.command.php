<?php

declare(strict_types=1);

namespace App\Services\Conversations\Commands;

use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Models\User;
use App\Models\ConversationMessage;

final readonly class SendConversationMessageCommand
{
    public function __construct(private ConversationMessageRepositoryInterface $repository) {}

    public function sendConversationMessage(User $user, string $conversationId, string $body, string $clientMessageId): ConversationMessage
    {
        return $this->repository->sendMessage($user, $conversationId, $body, $clientMessageId);
    }
}
