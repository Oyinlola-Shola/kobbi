<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Interfaces\ConversationSupportRepositoryInterface;
use App\Models\User;

final readonly class ListModerationReportsQuery
{
    public function __construct(private ConversationSupportRepositoryInterface $repository) {}

    public function listModerationReports(User $user, int $perPage): array
    {
        return $this->repository->listReports($user, $perPage);
    }
}
