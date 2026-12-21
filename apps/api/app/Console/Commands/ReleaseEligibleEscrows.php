<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Escrow\Commands\ReleaseEligibleEscrowsCommand;
use Illuminate\Console\Command;

final class ReleaseEligibleEscrows extends Command
{
    protected $signature = 'escrow:release-eligible';

    public function handle(ReleaseEligibleEscrowsCommand $command): int
    {
        $this->info((string) $command->releaseEligibleEscrows());

        return self::SUCCESS;
    }
}
