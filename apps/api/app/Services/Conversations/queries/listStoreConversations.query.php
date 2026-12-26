<?php

declare(strict_types=1);

namespace App\Services\Conversations\Queries;

use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListStoreConversationsQuery
{
    public function __construct(private ConversationMessageRepositoryInterface $repository) {}

    public function listStoreConversations(User $user, string $storeId, int $perPage): CursorPaginator
    {
        return $this->repository->listStoreConversations($user, $storeId, $perPage);
    }
}
