<?php

declare(strict_types=1);

namespace App\Resources;

use App\Enums\CommunicationRole;
use App\Enums\ConversationKind;
use App\Models\StoreConversation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StoreConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $conversation = $this->resource;
        assert($conversation instanceof StoreConversation);
        $store = $conversation->store;

        return [
            'id' => $conversation->id,
            'kind' => ConversationKind::StoreCustomer->value,
            'title' => $store->name,
            'storeSlug' => $store->slug,
            'participants' => [
                ['id' => $conversation->customer->id, 'displayName' => $conversation->customer->name,
                    'role' => CommunicationRole::Buyer->value],
                ['id' => $store->owner->id, 'displayName' => $store->owner->name,
                    'role' => CommunicationRole::StoreMember->value, 'storeSlug' => $store->slug],
            ],
            'unreadCount' => (int) ($conversation->unread_count ?? 0),
            'lastMessageAt' => ($conversation->last_message_at ?? $conversation->created_at)->toIso8601String(),
            'canReply' => true,
        ];
    }
}
