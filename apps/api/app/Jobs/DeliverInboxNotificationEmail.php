<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Notifications\Commands\DeliverInboxNotificationEmailCommand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class DeliverInboxNotificationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(private readonly string $notificationId) {}

    public function handle(DeliverInboxNotificationEmailCommand $command): void
    {
        $command->deliverInboxNotificationEmail($this->notificationId);
    }
}
