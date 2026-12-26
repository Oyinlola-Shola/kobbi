<?php

declare(strict_types=1);

namespace App\Services\Notifications\Commands;

use App\Configs\InboxDeliveryConfiguration;
use App\Interfaces\InboxNotificationRepositoryInterface;
use App\Interfaces\TransactionalMailInterface;

final readonly class DeliverInboxNotificationEmailCommand
{
    public function __construct(private InboxDeliveryConfiguration $configuration,
        private InboxNotificationRepositoryInterface $notifications, private TransactionalMailInterface $mail) {}

    public function deliverInboxNotificationEmail(string $notificationId): void
    {
        if (! $this->configuration->emailEnabled()) {
            return;
        }
        $recipient = $this->notifications->emailRecipient($notificationId);
        if ($recipient === null) {
            return;
        }
        $this->mail->send($recipient, 'New Kobbi notification', 'You have a new notification in your Kobbi inbox.');
        $this->notifications->markEmailDelivered($notificationId);
    }
}
