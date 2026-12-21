<?php

declare(strict_types=1);

namespace App\Services\Wallets\Queries;

use App\Interfaces\LedgerRepositoryInterface;

final readonly class GetStoreWalletHistoryQuery
{
    public function __construct(private LedgerRepositoryInterface $ledger) {}

    public function getStoreWalletHistory(string $storeId): array
    {
        return $this->ledger->getStoreWalletHistory($storeId);
    }
}
