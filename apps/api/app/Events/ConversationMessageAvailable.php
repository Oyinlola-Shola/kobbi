<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ConversationMessageAvailable implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    public function __construct(public string $conversationId, public string $messageId, public int $sequence) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('conversations.'.$this->conversationId)];
    }

    public function broadcastWith(): array
    {
        return ['conversationId' => $this->conversationId, 'messageId' => $this->messageId, 'sequence' => $this->sequence];
    }
}
