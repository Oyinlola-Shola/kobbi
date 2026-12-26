<?php

declare(strict_types=1);

namespace App\Services\Conversations\Queries;

use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListConversationsQuery
{
    public function __construct(private ConversationMessageRepositoryInterface $repository) {}

    public function listConversations(User $user, int $perPage): CursorPaginator
    {
        return $this->repository->listConversations($user, $perPage);
    }
}
