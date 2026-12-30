<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface PlatformAdministratorRepositoryInterface
{
    public function authorize(User $actor): void;

    public function list(User $actor, int $perPage): CursorPaginator;

    public function create(User $actor, string $userId, string $reason): User;
}
