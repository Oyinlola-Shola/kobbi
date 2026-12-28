<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\StorePermission;
use App\Errors\RequestConflictException;
use App\Enums\InboxNotificationType;
use App\Models\InboxNotification;
use App\Models\Store;
use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Services\Notifications\Commands\QueueInboxNotificationEmailCommand;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\ConversationMessage;
use App\Models\ConversationDeliveryCursor;
use App\Models\ConversationReadCursor;
use App\Models\StoreConversation;
use App\Models\User;
use App\Interfaces\UserActivityRepositoryInterface;
use App\Enums\UserActivityType;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final readonly class EloquentConversationMessageRepository implements ConversationMessageRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access, private UserActivityRepositoryInterface $activity, private QueueInboxNotificationEmailCommand $queueEmail) {}

    public function listConversations(User $user, int $perPage): CursorPaginator
    {
        return $this->conversationPage($this->summaryQuery($user)->where('customer_user_id', $user->id), $perPage);
    }

    public function getConversation(User $user, string $conversationId): StoreConversation
    {
        $this->authorizeConversation($user, $conversationId);

        return $this->summaryQuery($user)->whereKey($conversationId)->firstOrFail();
    }

    public function listStoreConversations(User $user, string $storeId, int $perPage): CursorPaginator
    {
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::MessagesManage);

        return $this->conversationPage($this->summaryQuery($user)->where('store_id', $storeId), $perPage);
    }

    public function listMessages(User $user, string $conversationId, int $perPage): CursorPaginator
    {
        $this->authorizeConversation($user, $conversationId);

        return $this->withDeliveryState(ConversationMessage::query()->select('conversation_messages.*'))->with('conversation')->where('conversation_id', $conversationId)
            ->orderByDesc('sequence')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function sendMessage(User $user, string $conversationId, string $body, string $clientMessageId): ConversationMessage
    {
        return DB::transaction(function () use ($user, $conversationId, $body, $clientMessageId): ConversationMessage {
            $conversation = $this->authorizeConversation($user, $conversationId, true);
            if (DB::table('conversation_blocks')->where('conversation_id', $conversationId)->exists()) {
                throw new RequestConflictException();
            }
            $existing = ConversationMessage::query()->where('conversation_id', $conversationId)
                ->where('sender_user_id', $user->id)->where('client_message_id', $clientMessageId)->first();
            if ($existing !== null) {
                if ($existing->body !== $body) {
                    throw new RequestConflictException();
                }

                return $existing->setRelation('conversation', $conversation);
            }
            $sequence = (int) ConversationMessage::query()->where('conversation_id', $conversationId)->max('sequence') + 1;
            $message = ConversationMessage::query()->create(['conversation_id' => $conversationId,
                'sender_user_id' => $user->id, 'sender_display_name' => $user->name,
                'client_message_id' => $clientMessageId, 'sequence' => $sequence, 'body' => $body, 'created_at' => now()]);
            $this->activity->record($user, UserActivityType::MessageSent, $conversationId);
            $conversation->fill(['last_message_at' => $message->created_at])->save();
            $recipient = $conversation->customer_user_id === $user->id
                ? Store::query()->whereKey($conversation->store_id)->value('owner_user_id')
                : $conversation->customer_user_id;
            if ($recipient !== null && $recipient !== $user->id) {
                $notification = InboxNotification::query()->create(['user_id' => $recipient,
                    'type' => InboxNotificationType::ConversationMessage, 'subject_id' => $conversation->id]);
                $this->queueEmail->queueInboxNotificationEmail($notification->id);
            }

            return $message->setRelation('conversation', $conversation);
        });
    }

    public function markRead(User $user, string $conversationId, string $messageId): ConversationReadCursor
    {
        return DB::transaction(function () use ($user, $conversationId, $messageId): ConversationReadCursor {
            $this->authorizeConversation($user, $conversationId, true);
            $message = ConversationMessage::query()->where('conversation_id', $conversationId)->whereKey($messageId)->firstOrFail();
            $this->saveDeliveryCursor($user, $conversationId, $message);
            $cursor = ConversationReadCursor::query()->firstOrNew(['conversation_id' => $conversationId, 'user_id' => $user->id]);
            if ($cursor->exists) {
                $current = ConversationMessage::query()->where('conversation_id', $conversationId)->whereKey($cursor->message_id)->firstOrFail();
                if ($current->sequence >= $message->sequence) {
                    return $cursor;
                }
            }
            $cursor->fill(['message_id' => $messageId])->save();

            return $cursor;
        });
    }

    public function markDelivered(User $user, string $conversationId, string $messageId): ConversationDeliveryCursor
    {
        return DB::transaction(function () use ($user, $conversationId, $messageId): ConversationDeliveryCursor {
            $this->authorizeConversation($user, $conversationId, true);
            $message = ConversationMessage::query()->where('conversation_id', $conversationId)->whereKey($messageId)->firstOrFail();

            return $this->saveDeliveryCursor($user, $conversationId, $message);
        });
    }

    private function saveDeliveryCursor(User $user, string $conversationId, ConversationMessage $message): ConversationDeliveryCursor
    {
        $cursor = ConversationDeliveryCursor::query()->firstOrNew(['conversation_id' => $conversationId, 'user_id' => $user->id]);
        if ($cursor->exists) {
            $current = ConversationMessage::query()->where('conversation_id', $conversationId)->whereKey($cursor->message_id)->firstOrFail();
            if ($current->sequence >= $message->sequence) {
                return $cursor;
            }
        }
        $cursor->fill(['message_id' => $message->id])->save();

        return $cursor;
    }

    private function withDeliveryState($query)
    {
        foreach (['read' => 'conversation_read_cursors', 'delivered' => 'conversation_delivery_cursors'] as $state => $table) {
            $query->selectSub(DB::table($table.' as cursor')
                ->join('conversation_messages as acknowledged', 'acknowledged.id', '=', 'cursor.message_id')
                ->join('store_conversations as conversation', 'conversation.id', '=', 'cursor.conversation_id')
                ->whereColumn('cursor.conversation_id', 'conversation_messages.conversation_id')
                ->whereColumn('acknowledged.sequence', '>=', 'conversation_messages.sequence')
                ->whereColumn('cursor.user_id', '<>', 'conversation_messages.sender_user_id')
                ->where(fn ($query) => $query->whereColumn('conversation.customer_user_id', 'conversation_messages.sender_user_id')
                    ->orWhereColumn('cursor.user_id', 'conversation.customer_user_id'))
                ->selectRaw('count(*)'), $state.'_count');
        }

        return $query;
    }

    private function summaryQuery(User $user)
    {
        return ConversationSummaries::forUser($user);
    }

    private function conversationPage($query, int $perPage): CursorPaginator
    {
        return $query->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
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
