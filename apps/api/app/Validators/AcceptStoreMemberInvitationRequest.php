<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\StoreMemberInvitationLimits;

final class AcceptStoreMemberInvitationRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'token' => [
                'required', 'string', 'size:'.StoreMemberInvitationLimits::TOKEN_LENGTH,
                'regex:/\A[a-f0-9]+\z/i',
            ],
        ];
    }
}
