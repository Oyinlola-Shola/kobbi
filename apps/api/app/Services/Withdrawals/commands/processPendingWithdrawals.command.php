<?php

declare(strict_types=1);

namespace App\Services\Withdrawals\Commands;

use App\Constants\MaintenanceLimits;
use App\Interfaces\WithdrawalRepositoryInterface;
use Throwable;

final readonly class ProcessPendingWithdrawalsCommand
{
    public function __construct(private WithdrawalRepositoryInterface $withdrawals, private ProcessStoreWithdrawalCommand $process) {}

    public function processPendingWithdrawals(): int
    {
        $count = 0;
        foreach ($this->withdrawals->pending(MaintenanceLimits::DEFAULT_BATCH_SIZE) as $id) {
            try {
                $this->process->processStoreWithdrawal($id);
                $count++;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $count;
    }
}
