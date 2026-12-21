<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Interfaces\PlatformAdministrationRepositoryInterface;

final readonly class GetAdministrativeDisputesQuery
{
    public function __construct(private PlatformAdministrationRepositoryInterface $administration) {}

    public function getAdministrativeDisputes(): array
    {
        return $this->administration->getAdministrativeDisputes();
    }
}
