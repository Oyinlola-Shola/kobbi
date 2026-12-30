<?php

declare(strict_types=1);

namespace App\Services\Conversations\Queries;

use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListConversationMessagesQuery
{
    public function __construct(private ConversationMessageRepositoryInterface $repository) {}

    public function listConversationMessages(User $user, string $conversationId, int $perPage): CursorPaginator
    {
        return $this->repository->listMessages($user, $conversationId, $perPage);
    }
}
