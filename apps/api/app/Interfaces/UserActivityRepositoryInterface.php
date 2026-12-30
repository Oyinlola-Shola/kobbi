<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\UserActivityType;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface UserActivityRepositoryInterface
{
    public function record(User $user, UserActivityType $type, string $subjectId): void;

    public function listForUser(User $user, int $perPage): CursorPaginator;

    public function deleteBefore(string $cutoff): int;
}
