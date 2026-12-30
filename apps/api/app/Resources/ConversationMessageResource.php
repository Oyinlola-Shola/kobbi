<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\ConversationMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ConversationMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $message = $this->resource;
        assert($message instanceof ConversationMessage);

        $role = $message->sender_user_id === $message->conversation->customer_user_id ? 'buyer' : 'store_member';

        return ['id' => $message->id, 'conversationId' => $message->conversation_id,
            'sender' => ['id' => $message->sender_user_id, 'displayName' => $message->sender_display_name, 'role' => $role],
            'clientMessageId' => $message->client_message_id, 'sequence' => $message->sequence,
            'body' => $message->body, 'sentAt' => $message->created_at, 'delivery' => $message->read_count > 0 ? 'read' : ($message->delivered_count > 0 ? 'delivered' : 'sent')];
    }
}
