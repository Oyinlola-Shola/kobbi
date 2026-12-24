<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Models\User;

final class CheckStoreCanSellQuery
{
    public function checkStoreCanSell(User $user): bool
    {
        // Evaluate if the user's store can sell; placeholder returning false.
        return false;
    }
}
