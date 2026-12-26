<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;
use Closure;

interface OrderRiskHoldRepositoryInterface
{
    public function transaction(Closure $operation): mixed;

    public function active(string $orderId): bool;

    public function authorize(User $actor): void;

    public function place(User $actor, string $orderId, string $reason): string;

    public function release(User $actor, string $orderId, string $reason): string;
}
