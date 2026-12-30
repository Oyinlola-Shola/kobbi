<?php

declare(strict_types=1);

namespace App\Services\Wallets\Queries;

use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListStoreLedgerEntriesQuery
{
    public function __construct(private WalletLedgerRepositoryInterface $repository) {}

    public function listStoreLedgerEntries(User $user, string $storeId, int $perPage): CursorPaginator
    {
        return $this->repository->history($user, $storeId, $perPage);
    }
}
