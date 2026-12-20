<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\AuditConstants;
use App\Enums\PlatformPermission;
use Illuminate\Validation\Rule;

final class GrantPlatformPermissionRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'permission' => ['required', 'string', Rule::enum(PlatformPermission::class)],
            'reason' => ['required', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_REASON_LENGTH],
            ...$this->protectedAccountFields(),
        ];
    }
}
