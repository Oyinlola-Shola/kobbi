<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Escrow\Commands\RecoverEscrowProcessingFeesCommand;
use Illuminate\Console\Command;

final class RecoverEscrowProcessingFees extends Command
{
    protected $signature = 'escrow:recover-processing-fees';

    public function handle(RecoverEscrowProcessingFeesCommand $command): int
    {
        $this->info((string) $command->recoverEscrowProcessingFees());

        return self::SUCCESS;
    }
}
