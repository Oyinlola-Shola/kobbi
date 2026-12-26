<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Constants\MaintenanceLimits;
use App\Interfaces\PaymentFeeRecoveryRepositoryInterface;
use Throwable;

final readonly class ReconcilePendingPaymentFeesCommand
{
    public function __construct(private PaymentFeeRecoveryRepositoryInterface $fees, private ReconcilePaymentFeeCommand $reconcile) {}

    public function reconcilePendingPaymentFees(): int
    {
        $candidates = $this->fees->candidates(MaintenanceLimits::DEFAULT_BATCH_SIZE);
        foreach ($candidates as $candidate) {
            try {
                $this->reconcile->reconcilePaymentFee($candidate->order_id, $candidate->payment_id);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return count($candidates);
    }
}
