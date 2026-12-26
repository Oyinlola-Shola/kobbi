<?php

declare(strict_types=1);

namespace App\Services\Wallets\Commands;

use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\Wallet;

final readonly class ProvisionStoreWalletCommand
{
    public function __construct(private WalletLedgerRepositoryInterface $repository) {}

    public function provisionStoreWallet(string $storeId, string $currency): Wallet
    {
        return $this->repository->provisionWallet($storeId, $currency);
    }
}
