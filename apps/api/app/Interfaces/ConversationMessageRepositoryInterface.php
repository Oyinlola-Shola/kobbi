<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\ConversationMessage;
use App\Models\ConversationDeliveryCursor;
use App\Models\ConversationReadCursor;
use App\Models\User;
use App\Models\StoreConversation;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface ConversationMessageRepositoryInterface
{
    public function listConversations(User $user, int $perPage): CursorPaginator;

    public function getConversation(User $user, string $conversationId): StoreConversation;

    public function listStoreConversations(User $user, string $storeId, int $perPage): CursorPaginator;

    public function listMessages(User $user, string $conversationId, int $perPage): CursorPaginator;

    public function sendMessage(User $user, string $conversationId, string $body, string $clientMessageId): ConversationMessage;

    public function markDelivered(User $user, string $conversationId, string $messageId): ConversationDeliveryCursor;

    public function markRead(User $user, string $conversationId, string $messageId): ConversationReadCursor;
}
