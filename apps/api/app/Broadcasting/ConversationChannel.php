<?php

declare(strict_types=1);

namespace App\Broadcasting;

use App\Errors\StorePermissionRequiredException;
use App\Interfaces\ConversationMessageRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class ConversationChannel
{
    public function __construct(private ConversationMessageRepositoryInterface $conversations) {}

    public function join(User $user, string $conversationId): bool
    {
        try {
            $this->conversations->getConversation($user, $conversationId);

            return true;
        } catch (ModelNotFoundException|StorePermissionRequiredException) {
            return false;
        }
    }
}
