<?php

declare(strict_types=1);

namespace App\Interfaces;

interface StoreSellingEligibilityInterface
{
    public function canSell(string $storeId): bool;
}
