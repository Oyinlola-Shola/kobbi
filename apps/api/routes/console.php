<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('payments:reconcile-webhooks')->everyMinute()->withoutOverlapping();

Schedule::command('escrow:release-eligible')->everyMinute()->withoutOverlapping();

Schedule::command('orders:expire-unpaid')->everyMinute()->withoutOverlapping();

Schedule::command('orders:confirm-delivered')->everyMinute()->withoutOverlapping();

Schedule::command('escrow:recover-processing-fees')->everyMinute()->withoutOverlapping();

Schedule::command('advertising:advance-campaigns')->everyMinute()->withoutOverlapping();

Schedule::command('withdrawals:process')->everyMinute()->withoutOverlapping();

Schedule::command('refunds:process')->everyMinute()->withoutOverlapping();
