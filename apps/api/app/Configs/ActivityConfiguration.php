<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class ActivityConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function retentionDays(): int
    {
        return max(1, (int) $this->configuration->get('kobbi.activity.retention_days'));
    }
}
