<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\StoreMembershipLimits;

final class StoreSettingsRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:170'],
            'description' => ['sometimes', 'nullable', 'string', 'max:'.StoreMembershipLimits::DESCRIPTION_LENGTH],
            'support_email' => ['sometimes', 'nullable', 'email', 'max:'.StoreMembershipLimits::EMAIL_LENGTH],
            'timezone' => ['sometimes', 'required', 'timezone'],
        ];
    }
}
