<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\AdCampaigns\Commands\AdvanceAdvertisingCampaignsCommand;
use Illuminate\Console\Command;

final class AdvanceAdvertisingCampaigns extends Command
{
    protected $signature = 'advertising:advance-campaigns';

    public function handle(AdvanceAdvertisingCampaignsCommand $command): int
    {
        $this->info((string) $command->advanceAdvertisingCampaigns());

        return self::SUCCESS;
    }
}
