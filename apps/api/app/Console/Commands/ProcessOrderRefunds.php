<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Refunds\Commands\ProcessOrderRefundsCommand;
use Illuminate\Console\Command;

final class ProcessOrderRefunds extends Command
{
    protected $signature = 'refunds:process';

    public function handle(ProcessOrderRefundsCommand $command): int
    {
        $this->info((string) $command->processOrderRefunds());

        return self::SUCCESS;
    }
}
