<?php

declare(strict_types=1);

namespace App\Validators;

final class SupportStatusRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['status' => ['required', \Illuminate\Validation\Rule::enum(\App\Enums\ConversationSupportStatus::class)], 'reason' => ['required', 'string', 'max:1000']];
    }
}
