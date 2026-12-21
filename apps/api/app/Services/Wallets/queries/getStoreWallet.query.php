<?php

declare(strict_types=1);

namespace App\Services\Wallets\Queries;

use App\Interfaces\LedgerRepositoryInterface;

final readonly class GetStoreWalletQuery
{
    public function __construct(private LedgerRepositoryInterface $ledger) {}

    public function getStoreWallet(string $storeId): array
    {
        return $this->ledger->getStoreWallet($storeId);
    }
}
