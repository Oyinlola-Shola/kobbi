<?php

declare(strict_types=1);

namespace App\Interfaces;

interface PlatformBalanceProviderInterface
{
    public function platformBalances(string $accountReference): array;
}
