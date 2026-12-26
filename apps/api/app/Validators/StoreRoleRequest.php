<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\StoreMembershipLimits;
use App\Enums\StorePermission;
use Illuminate\Validation\Rule;

final class StoreRoleRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.StoreMembershipLimits::ROLE_NAME_LENGTH],
            'permissions' => ['required', 'array'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::enum(StorePermission::class)],
        ];
    }
}
