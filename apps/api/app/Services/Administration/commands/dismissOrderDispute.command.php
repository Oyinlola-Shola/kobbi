<?php

declare(strict_types=1);

namespace App\Services\Administration\Commands;

use App\Interfaces\PlatformAdministrationRepositoryInterface;

final readonly class DismissOrderDisputeCommand
{
    public function __construct(private PlatformAdministrationRepositoryInterface $administration) {}

    public function dismissOrderDispute(string $disputeId, string $actorId, string $reason): array
    {
        return $this->administration->dismissOrderDispute($disputeId, $actorId, $reason);
    }
}
