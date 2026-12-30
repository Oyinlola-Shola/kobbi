<?php

declare(strict_types=1);

namespace App\Services\Notifications\Commands;

use App\Configs\InboxDeliveryConfiguration;
use App\Jobs\DeliverInboxNotificationEmail;

final readonly class QueueInboxNotificationEmailCommand
{
    public function __construct(private InboxDeliveryConfiguration $configuration) {}

    public function queueInboxNotificationEmail(string $notificationId): void
    {
        if ($this->configuration->emailEnabled()) {
            DeliverInboxNotificationEmail::dispatch($notificationId)->afterCommit();
        }
    }
}
