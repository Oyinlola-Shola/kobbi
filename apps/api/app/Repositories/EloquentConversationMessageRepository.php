<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\StorePermission;
use App\Enums\InboxNotificationType;
use App\Models\InboxNotification;
use App\Models\Store;
use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\ConversationMessage;
use App\Models\ConversationReadCursor;
use App\Models\StoreConversation;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final readonly class EloquentConversationMessageRepository implements ConversationMessageRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access) {}

    public function listMessages(User $user, string $conversationId, int $perPage): CursorPaginator
    {
        $this->authorizeConversation($user, $conversationId);

        return ConversationMessage::query()->where('conversation_id', $conversationId)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function sendMessage(User $user, string $conversationId, string $body): ConversationMessage
    {
        return DB::transaction(function () use ($user, $conversationId, $body): ConversationMessage {
            $conversation = $this->authorizeConversation($user, $conversationId, true);
            $message = ConversationMessage::query()->create(['conversation_id' => $conversationId,
                'sender_user_id' => $user->id, 'body' => $body, 'created_at' => now()]);
            $conversation->fill(['last_message_at' => $message->created_at])->save();
            $recipient = $conversation->customer_user_id === $user->id
                ? Store::query()->whereKey($conversation->store_id)->value('owner_user_id')
                : $conversation->customer_user_id;
            if ($recipient !== null && $recipient !== $user->id) {
                InboxNotification::query()->create(['user_id' => $recipient,
                    'type' => InboxNotificationType::ConversationMessage, 'subject_id' => $conversation->id]);
            }

            return $message;
        });
    }

    public function markRead(User $user, string $conversationId, string $messageId): ConversationReadCursor
    {
        return DB::transaction(function () use ($user, $conversationId, $messageId): ConversationReadCursor {
            $this->authorizeConversation($user, $conversationId, true);
            $message = ConversationMessage::query()->where('conversation_id', $conversationId)->whereKey($messageId)->firstOrFail();
            $cursor = ConversationReadCursor::query()->firstOrNew(['conversation_id' => $conversationId, 'user_id' => $user->id]);
            if ($cursor->exists) {
                $current = ConversationMessage::query()->where('conversation_id', $conversationId)->whereKey($cursor->message_id)->firstOrFail();
                if ($current->created_at->greaterThan($message->created_at)
                    || ($current->created_at->equalTo($message->created_at) && strcmp($current->id, $message->id) >= 0)) {
                    return $cursor;
                }
            }
            $cursor->fill(['message_id' => $messageId])->save();

            return $cursor;
        });
    }

    private function authorizeConversation(User $user, string $id, bool $lock = false): StoreConversation
    {
        $conversation = StoreConversation::query()->whereKey($id)->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
        if ($conversation->customer_user_id !== $user->id) {
            try {
                $this->access->verifyStoreMemberHasPermission($user, $conversation->store_id, StorePermission::MessagesManage);
            } catch (ModelNotFoundException) {
                throw (new ModelNotFoundException())->setModel(StoreConversation::class, [$id]);
            }
        }

        return $conversation;
    }
}
