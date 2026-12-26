<?php

declare(strict_types=1);

namespace App\Services\Users\Commands;

use App\Configs\ActivityConfiguration;
use App\Interfaces\UserActivityRepositoryInterface;

final readonly class ExpireUserActivityCommand
{
    public function __construct(private UserActivityRepositoryInterface $repository, private ActivityConfiguration $configuration) {}

    public function expireUserActivity(): int
    {
        return $this->repository->deleteBefore(now()->subDays($this->configuration->retentionDays())->toDateTimeString());
    }
}
