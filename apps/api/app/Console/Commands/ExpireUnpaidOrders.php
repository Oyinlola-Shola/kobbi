<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Orders\Commands\ExpireUnpaidOrdersCommand;
use Illuminate\Console\Command;

final class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid';

    public function handle(ExpireUnpaidOrdersCommand $command): int
    {
        $this->info((string) $command->expireUnpaidOrders());

        return self::SUCCESS;
    }
}
