<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Payments\Commands\ReconcilePaymentWebhooksCommand;
use Illuminate\Console\Command;

final class ReconcilePaymentWebhooks extends Command
{
    protected $signature = 'payments:reconcile-webhooks';

    public function handle(ReconcilePaymentWebhooksCommand $command): int
    {
        $this->info((string) $command->reconcilePaymentWebhooks());

        return self::SUCCESS;
    }
}
