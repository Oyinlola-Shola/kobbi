<?php

declare(strict_types=1);

namespace App\Validators;

final class StoreMemberRoleRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['roleId' => ['required', 'uuid']];
    }
}
