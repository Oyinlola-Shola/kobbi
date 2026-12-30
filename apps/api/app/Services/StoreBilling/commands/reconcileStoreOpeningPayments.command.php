<?php

declare(strict_types=1);

namespace App\Services\StoreBilling\Commands;

use App\Constants\MaintenanceLimits;
use App\Interfaces\StoreOpeningPaymentRepositoryInterface;
use Throwable;

final readonly class ReconcileStoreOpeningPaymentsCommand
{
    public function __construct(private StoreOpeningPaymentRepositoryInterface $payments,
        private CompleteStoreOpeningPaymentCommand $complete) {}

    public function reconcileStoreOpeningPayments(): int
    {
        $count = 0;
        foreach ($this->payments->pending(MaintenanceLimits::DEFAULT_BATCH_SIZE) as $payment) {
            try {
                $count += (int) $this->complete->completeStoreOpeningPayment($payment->id);
            } catch (Throwable) {
                continue;
            } finally {
                $this->payments->markChecked($payment->id);
            }
        }

        return $count;
    }
}
