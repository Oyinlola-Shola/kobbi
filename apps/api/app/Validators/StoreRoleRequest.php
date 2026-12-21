<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\StoreRoleNameLimits;
use App\Constants\StoreRolePermissionLimits;
use App\Enums\StoreMemberRole;
use App\Enums\StorePermission;
use Illuminate\Validation\Rule;

final class StoreRoleRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'alpha_dash:ascii', 'min:'.StoreRoleNameLimits::MINIMUM_LENGTH,
                'max:'.StoreRoleNameLimits::MAXIMUM_LENGTH,
                Rule::notIn(array_map(static fn (StoreMemberRole $role): string => $role->value, StoreMemberRole::cases())),
                Rule::unique('store_roles', 'name')->where('store_id', $this->route('store')->id)
                    ->ignore($this->route('role'), 'name'),
            ],
            'permissions' => ['required', 'array', 'min:'.StoreRolePermissionLimits::MINIMUM_COUNT,
                'max:'.StoreRolePermissionLimits::MAXIMUM_COUNT],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(array_column(StorePermission::cases(), 'value'))],
            'isSystem' => ['prohibited'],
            'is_system' => ['prohibited'],
            'storeId' => ['prohibited'],
            'store_id' => ['prohibited'],
        ];
    }
}
