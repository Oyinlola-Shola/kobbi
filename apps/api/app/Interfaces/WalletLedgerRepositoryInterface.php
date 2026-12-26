<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\LedgerAccountType;
use App\Models\LedgerAccount;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface WalletLedgerRepositoryInterface
{
    public function provisionWallet(string $storeId, string $currency): Wallet;

    public function platformAccount(LedgerAccountType $type, string $currency): LedgerAccount;

    public function post(string $reference, string $idempotencyKey, array $lines, ?string $reversesTransactionId): LedgerTransaction;

    public function balances(User $user, string $storeId, string $currency): array;

    public function history(User $user, string $storeId, int $perPage): CursorPaginator;
}
