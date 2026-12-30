<?php

declare(strict_types=1);

namespace App\Services\Stores;

use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Interfaces\StoreSellingEligibilityInterface;
use App\Services\StoreVerification\Queries\GetSellerVerificationQuery;

final readonly class StoreSellingEligibility implements StoreSellingEligibilityInterface
{
    public function __construct(private StoreConnectedAccountRepositoryInterface $stores, private GetSellerVerificationQuery $verification) {}

    public function canSell(string $storeId): bool
    {
        $store = $this->stores->findStoreForSelling($storeId);

        return $this->verification->getSellerVerification($storeId, $store->owner)['canSell'];
    }
}
