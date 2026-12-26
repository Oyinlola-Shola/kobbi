<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Interfaces\AdministrationReadRepositoryInterface;
use App\Models\User;

final readonly class GetAdministrationUserQuery
{
    public function __construct(private AdministrationReadRepositoryInterface $repository) {}

    public function getAdministrationUser(User $actor, string $userId): User
    {
        return $this->repository->user($actor, $userId);
    }
}
