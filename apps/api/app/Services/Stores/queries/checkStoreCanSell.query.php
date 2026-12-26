<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Models\User;
use App\Services\StoreVerification\Queries\GetSellerVerificationQuery;

final readonly class CheckStoreCanSellQuery
{
    public function __construct(private GetSellerVerificationQuery $verification) {}

    public function checkStoreCanSell(User $user, string $storeId): array
    {
        $result = $this->verification->getSellerVerification($storeId, $user);

        return ['canSell' => $result['canSell'], 'providerReady' => $result['providerReady'],
            'manualPayoutsConfirmed' => $result['manualPayoutsConfirmed'], 'sellingBlockers' => $result['sellingBlockers']];
    }
}
