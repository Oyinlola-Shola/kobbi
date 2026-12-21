<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\OrderReceipts\Commands\AutomaticallyConfirmOrderReceiptsCommand;
use Illuminate\Console\Command;

final class AutomaticallyConfirmOrderReceipts extends Command
{
    protected $signature = 'orders:confirm-delivered';

    public function handle(AutomaticallyConfirmOrderReceiptsCommand $command): int
    {
        $this->info((string) $command->automaticallyConfirmOrderReceipts());

        return self::SUCCESS;
    }
}
