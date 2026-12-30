<?php

declare(strict_types=1);

namespace App\Services\Disputes\Queries;

use App\Interfaces\OrderDisputeRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListAdministrationDisputesQuery
{
    public function __construct(private OrderDisputeRepositoryInterface $disputes) {}

    public function listAdministrationDisputes(User $actor, int $perPage): CursorPaginator
    {
        return $this->disputes->listAdministration($actor, $perPage);
    }
}
