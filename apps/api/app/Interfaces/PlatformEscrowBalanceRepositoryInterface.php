<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface PlatformEscrowBalanceRepositoryInterface
{
    public function heldAmounts(): array;

    public function record(string $currency, int $held, ?int $available, ?int $pending, ?int $reserve, string $status): void;

    public function isRecentlyFunded(string $currency): bool;

    public function latestForAdministrator(User $actor, int $perPage): CursorPaginator;
}
