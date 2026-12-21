<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Withdrawals\Commands\ProcessWithdrawalsCommand;
use Illuminate\Console\Command;

final class ProcessWithdrawals extends Command
{
    protected $signature = 'withdrawals:process';

    public function handle(ProcessWithdrawalsCommand $command): int
    {
        $this->info((string) $command->processWithdrawals());

        return self::SUCCESS;
    }
}
