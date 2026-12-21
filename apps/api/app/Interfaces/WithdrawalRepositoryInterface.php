<?php

declare(strict_types=1);

namespace App\Interfaces;

interface WithdrawalRepositoryInterface
{
    public function getWithdrawalExecutionCandidates(?string $afterId): array;

    public function prepareWithdrawalExecution(string $storeId, string $id, string $account, int $feeReserve): bool;

    public function withWithdrawalExecutionLock(string $storeId, string $id, callable $operation): void;

    public function recordWithdrawalExecution(string $storeId, string $id, \App\Dtos\Payouts\CreatedPayout $payout): void;

    public function requestWithdrawal(string $storeId, string $userId, string $destination, int $amount, string $currency, string $keyHash, array $limits): array;

    public function getStoreWithdrawals(string $storeId): array;
}
