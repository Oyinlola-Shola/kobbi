<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\LedgerTransactionType;

interface LedgerRepositoryInterface
{
    public function postLedgerTransaction(string $storeId, string $reference, string $idempotencyKey, LedgerTransactionType $type, array $lines): string;

    public function getStoreWallet(string $storeId): array;

    public function getStoreWalletHistory(string $storeId): array;
}
