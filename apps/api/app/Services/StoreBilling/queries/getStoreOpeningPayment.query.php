<?php

declare(strict_types=1);

namespace App\Services\StoreBilling\Queries;

use App\Interfaces\StoreOpeningPaymentRepositoryInterface;
use App\Models\User;

final readonly class GetStoreOpeningPaymentQuery
{
    public function __construct(private StoreOpeningPaymentRepositoryInterface $payments) {}

    public function getStoreOpeningPayment(User $owner, string $storeId): ?object
    {
        return $this->payments->owned($owner, $storeId);
    }
}
