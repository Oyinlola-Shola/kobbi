<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Interfaces\AdministrationReadRepositoryInterface;
use App\Models\User;

final readonly class GetAdministrationAccessQuery
{
    public function __construct(private AdministrationReadRepositoryInterface $repository) {}

    public function getAdministrationAccess(User $actor): array
    {
        return $this->repository->access($actor);
    }
}
