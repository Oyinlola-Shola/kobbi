<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface StockMovementRepositoryInterface
{
    public function listMovements(User $user, string $storeId, int $perPage, ?string $variantId = null): CursorPaginator;
}
