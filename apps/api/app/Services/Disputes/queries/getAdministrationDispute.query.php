<?php

declare(strict_types=1);

namespace App\Services\Disputes\Queries;

use App\Interfaces\OrderDisputeRepositoryInterface;
use App\Models\User;

final readonly class GetAdministrationDisputeQuery
{
    public function __construct(private OrderDisputeRepositoryInterface $disputes) {}

    public function getAdministrationDispute(User $actor, string $disputeId): array
    {
        return $this->disputes->administration($actor, $disputeId);
    }
}
