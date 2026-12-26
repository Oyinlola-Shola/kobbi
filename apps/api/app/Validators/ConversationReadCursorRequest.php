<?php

declare(strict_types=1);

namespace App\Validators;

final class ConversationReadCursorRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['messageId' => ['required', 'uuid']];
    }
}
