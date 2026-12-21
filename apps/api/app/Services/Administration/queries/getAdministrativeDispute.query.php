<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Interfaces\PlatformAdministrationRepositoryInterface;

final readonly class GetAdministrativeDisputeQuery
{
    public function __construct(private PlatformAdministrationRepositoryInterface $administration) {}

    public function getAdministrativeDispute(string $disputeId): array
    {
        return $this->administration->getAdministrativeDispute($disputeId);
    }
}
