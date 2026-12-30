<?php

declare(strict_types=1);

namespace App\Enums;

enum InboxNotificationType: string
{
    case ConversationMessage = 'conversation.message';
}
