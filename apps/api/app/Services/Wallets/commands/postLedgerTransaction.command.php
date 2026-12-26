<?php

declare(strict_types=1);

namespace App\Services\Wallets\Commands;

use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\LedgerTransaction;

final readonly class PostLedgerTransactionCommand
{
    public function __construct(private WalletLedgerRepositoryInterface $repository) {}

    public function postLedgerTransaction(string $reference, string $idempotencyKey, array $lines, ?string $reversesTransactionId = null): LedgerTransaction
    {
        return $this->repository->post($reference, $idempotencyKey, $lines, $reversesTransactionId);
    }
}
