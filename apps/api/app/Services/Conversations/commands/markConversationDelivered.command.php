<?php

declare(strict_types=1);

namespace App\Services\Conversations\Commands;

use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Models\ConversationDeliveryCursor;
use App\Models\User;

final readonly class MarkConversationDeliveredCommand
{
    public function __construct(private ConversationMessageRepositoryInterface $repository) {}

    public function markConversationDelivered(User $user, string $conversationId, string $messageId): ConversationDeliveryCursor
    {
        return $this->repository->markDelivered($user, $conversationId, $messageId);
    }
}
