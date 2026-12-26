<?php

declare(strict_types=1);

namespace App\Services\Wallets\Queries;

use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\User;

final readonly class GetStoreWalletQuery
{
    public function __construct(private WalletLedgerRepositoryInterface $repository) {}

    public function getStoreWallet(User $user, string $storeId, string $currency): array
    {
        return $this->repository->balances($user, $storeId, $currency);
    }
}
