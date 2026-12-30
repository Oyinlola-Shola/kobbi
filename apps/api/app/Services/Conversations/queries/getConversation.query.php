<?php

declare(strict_types=1);

namespace App\Services\Conversations\Queries;

use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Models\User;
use App\Models\StoreConversation;

final readonly class GetConversationQuery
{
    public function __construct(private ConversationMessageRepositoryInterface $repository) {}

    public function getConversation(User $user, string $conversationId): StoreConversation
    {
        return $this->repository->getConversation($user, $conversationId);
    }
}
