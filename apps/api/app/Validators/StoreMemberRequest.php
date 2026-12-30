<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\StoreMembershipLimits;

final class StoreMemberRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:'.StoreMembershipLimits::EMAIL_LENGTH],
            'roleId' => ['required', 'uuid'],
        ];
    }
}
