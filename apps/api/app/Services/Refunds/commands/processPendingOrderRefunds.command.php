<?php

declare(strict_types=1);

namespace App\Services\Refunds\Commands;

use App\Constants\MaintenanceLimits;
use App\Interfaces\OrderRefundRepositoryInterface;
use Throwable;

final readonly class ProcessPendingOrderRefundsCommand
{
    public function __construct(private OrderRefundRepositoryInterface $refunds, private ProcessOrderRefundCommand $process) {}

    public function processPendingOrderRefunds(): int
    {
        $ids = $this->refunds->pending(MaintenanceLimits::DEFAULT_BATCH_SIZE);
        foreach ($ids as $id) {
            try {
                $this->process->processOrderRefund($id);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return count($ids);
    }
}
