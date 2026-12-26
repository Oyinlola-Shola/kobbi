<?php

declare(strict_types=1);

namespace App\Validators;

final class ConversationReportRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['messageId' => ['nullable', 'uuid'], 'reason' => ['required', 'string', 'max:1000']];
    }
}
