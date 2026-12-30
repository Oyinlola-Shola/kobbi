<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Interfaces\PlatformAdministratorRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListPlatformAdministratorsQuery
{
    public function __construct(private PlatformAdministratorRepositoryInterface $administrators) {}

    public function listPlatformAdministrators(User $actor, int $perPage): CursorPaginator
    {
        return $this->administrators->list($actor, $perPage);
    }
}
