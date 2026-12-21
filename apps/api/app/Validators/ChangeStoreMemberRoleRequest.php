<?php

declare(strict_types=1);

namespace App\Validators;

use Illuminate\Validation\Rule;

final class ChangeStoreMemberRoleRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['role' => [
            'required', 'string', Rule::notIn(['owner']),
            Rule::exists('store_roles', 'name')->where('store_id', $this->route('store')->id),
        ]];
    }
}
