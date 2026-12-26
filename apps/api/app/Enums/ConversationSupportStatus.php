<?php

declare(strict_types=1);

namespace App\Enums;

enum ConversationSupportStatus: string
{
    case Open = 'open';
    case Escalated = 'escalated';
    case Resolved = 'resolved';
}
