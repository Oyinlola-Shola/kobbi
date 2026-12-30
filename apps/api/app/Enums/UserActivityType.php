<?php

declare(strict_types=1);

namespace App\Enums;

enum UserActivityType: string
{
    case CartUpdated = 'cart.updated';
    case CartDeleted = 'cart.deleted';
    case QuestionSubmitted = 'product.question.submitted';
    case MessageSent = 'conversation.message.sent';
}
