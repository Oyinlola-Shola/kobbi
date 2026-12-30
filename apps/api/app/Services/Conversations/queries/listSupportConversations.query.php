<?php

declare(strict_types=1);

namespace App\Services\Conversations\Queries;

use App\Interfaces\ConversationSupportRepositoryInterface;
use App\Models\User;

final readonly class ListSupportConversationsQuery
{
    public function __construct(private ConversationSupportRepositoryInterface $repository) {}

    public function listSupportConversations(User $user, int $perPage): array
    {
        return $this->repository->listCases($user, $perPage);
    }
}
