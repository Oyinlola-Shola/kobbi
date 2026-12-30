<?php

declare(strict_types=1);

namespace App\Services\Advertising\Commands;

use App\Constants\MaintenanceLimits;
use App\Interfaces\AdvertisingCheckoutRepositoryInterface;
use Throwable;

final readonly class ReconcileAdvertisingCheckoutsCommand
{
    public function __construct(private AdvertisingCheckoutRepositoryInterface $checkouts,
        private ReconcileAdvertisingCheckoutCommand $reconcile) {}

    public function reconcileAdvertisingCheckouts(): int
    {
        $count = 0;
        foreach ($this->checkouts->pending(MaintenanceLimits::DEFAULT_BATCH_SIZE) as $checkout) {
            try {
                $count += (int) $this->reconcile->reconcileAdvertisingCheckout($checkout);
            } catch (Throwable) {
                continue;
            } finally {
                $this->checkouts->checked($checkout->id);
            }
        }

        return $count;
    }
}
