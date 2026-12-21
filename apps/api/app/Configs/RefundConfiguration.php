<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class RefundConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function isExecutionEnabled(): bool
    {
        return (bool) $this->configuration->get('payments.refund_execution_enabled');
    }
}
