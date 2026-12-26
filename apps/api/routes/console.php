<?php

use App\Services\Users\Commands\ExpireUserActivityCommand;
use App\Services\Orders\Commands\ExpireUnpaidOrdersCommand;
use App\Services\Escrow\Commands\ReleasePendingEscrowsCommand;
use App\Services\Payments\Commands\ProcessPaymentWebhooksCommand;
use App\Services\Media\Commands\CleanupExpiredMediaUploadsCommand;
use App\Services\Inventory\Commands\ExpireStockReservationsCommand;
use App\Services\Administration\Commands\ProvisionInitialSuperadminCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('media:cleanup-expired', function (): void {
    $deletedCount = app(CleanupExpiredMediaUploadsCommand::class)->cleanupExpiredMediaUploads();
    $this->info(sprintf('Deleted %d expired media objects.', $deletedCount));
})->purpose('Delete expired media uploads and orphaned objects');

Schedule::command('media:cleanup-expired')->everyFifteenMinutes()->withoutOverlapping();

Artisan::command('inventory:expire-reservations', function (): void {
    $expiredCount = app(ExpireStockReservationsCommand::class)->expireStockReservations();
    $this->info(sprintf('Expired %d stock reservations.', $expiredCount));
})->purpose('Release expired stock reservations');

Schedule::command('inventory:expire-reservations')->everyMinute()->withoutOverlapping();

Artisan::command('kobbi:provision-initial-superadmin {email} {--reason=}', function (ProvisionInitialSuperadminCommand $command): int {
    $user = $command->provisionInitialSuperadmin((string) $this->argument('email'), (string) $this->option('reason'));
    $this->info('Provisioned initial superadmin '.$user->email.'.');
    return 0;
})->purpose('Provision the first verified platform superadmin with an audit record');

Artisan::command('activity:expire', function (ExpireUserActivityCommand $command): void {
    $this->info(sprintf('Deleted %d expired activities.', $command->expireUserActivity()));
})->purpose('Expire old user activity records');

Schedule::command('activity:expire')->daily()->withoutOverlapping();

Artisan::command('orders:expire-unpaid', function (ExpireUnpaidOrdersCommand $command): void {
    $this->info(sprintf('Expired %d unpaid orders.', $command->expireUnpaidOrders()));
})->purpose('Expire unpaid marketplace orders');

Schedule::command('orders:expire-unpaid')->everyMinute()->withoutOverlapping();

Artisan::command('payments:process-webhooks', function (ProcessPaymentWebhooksCommand $command): void {
    $this->info(sprintf('Processed %d payment webhook events.', $command->processPaymentWebhooks()));
})->purpose('Process persisted payment webhook events');

Schedule::command('payments:process-webhooks')->everyMinute()->withoutOverlapping();

Artisan::command('escrow:release-eligible', function (ReleasePendingEscrowsCommand $command): void {
    $this->info(sprintf('Released %d eligible escrows.', $command->releasePendingEscrows()));
})->purpose('Release receipt-confirmed escrows after all hold conditions pass');

Schedule::command('escrow:release-eligible')->everyMinute()->withoutOverlapping();
