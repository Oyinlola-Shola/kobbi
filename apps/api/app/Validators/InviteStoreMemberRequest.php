<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\StoreMemberInvitationLimits;
use Illuminate\Validation\Rule;

final class InviteStoreMemberRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:'.StoreMemberInvitationLimits::MAXIMUM_EMAIL_LENGTH],
            'role' => [
                'required', 'string', Rule::notIn(['owner']),
                Rule::exists('store_roles', 'name')->where('store_id', $this->route('store')->id),
            ],
        ];
    }
}
