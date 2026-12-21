<?php

declare(strict_types=1);

namespace App\Services\Withdrawals\Queries;

use App\Interfaces\WithdrawalRepositoryInterface;

final readonly class GetStoreWithdrawalsQuery
{
    public function __construct(private WithdrawalRepositoryInterface $withdrawals) {}

    public function getStoreWithdrawals(string $storeId): array
    {
        return $this->withdrawals->getStoreWithdrawals($storeId);
    }
}
