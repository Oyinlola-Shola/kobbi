<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\ConversationMessageLimits;

final class ConversationMessageRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:'.ConversationMessageLimits::MAXIMUM_BODY_LENGTH],
            'clientMessageId' => ['required', 'string', 'alpha_dash:ascii', 'max:'.ConversationMessageLimits::MAXIMUM_CLIENT_IDENTIFIER_LENGTH]];
    }
}
