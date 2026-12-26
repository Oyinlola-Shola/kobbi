<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Users;

use App\Enums\InboxNotificationType;
use App\Interfaces\TransactionalMailInterface;
use App\Jobs\DeliverInboxNotificationEmail;
use App\Models\InboxNotification;
use App\Models\User;
use App\Models\UserPreference;
use App\Services\Notifications\Commands\DeliverInboxNotificationEmailCommand;
use App\Services\Notifications\Commands\QueueInboxNotificationEmailCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InboxNotificationEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_is_configured_respects_preferences_and_does_not_resend(): void
    {
        $user = User::factory()->create();
        $notification = InboxNotification::query()->create(['user_id' => $user->id,
            'type' => InboxNotificationType::ConversationMessage, 'subject_id' => (string) Str::uuid()]);
        $mail = \Mockery::mock(TransactionalMailInterface::class);
        $mail->shouldReceive('send')->once()->with($user->email, 'New Kobbi notification', 'You have a new notification in your Kobbi inbox.');
        $this->app->instance(TransactionalMailInterface::class, $mail);
        Queue::fake();
        $queue = app(QueueInboxNotificationEmailCommand::class);
        $deliver = app(DeliverInboxNotificationEmailCommand::class);
        config(['kobbi.notifications.email_delivery_enabled' => false]);
        $queue->queueInboxNotificationEmail($notification->id);
        Queue::assertNothingPushed();
        config(['kobbi.notifications.email_delivery_enabled' => true]);
        $queue->queueInboxNotificationEmail($notification->id);
        Queue::assertPushed(DeliverInboxNotificationEmail::class, 1);
        UserPreference::query()->insert(['user_id' => $user->id, 'email_notifications' => false]);
        $deliver->deliverInboxNotificationEmail($notification->id);
        $this->assertNull($notification->fresh()->email_delivered_at);
        UserPreference::query()->whereKey($user->id)->update(['email_notifications' => true]);
        $deliver->deliverInboxNotificationEmail($notification->id);
        $deliver->deliverInboxNotificationEmail($notification->id);
        $this->assertNotNull($notification->fresh()->email_delivered_at);
    }
}
