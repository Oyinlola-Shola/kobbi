<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\AuditConstants;
use App\Enums\RestrictionAction;
use App\Rules\PasswordByteLength;
use Illuminate\Validation\Rule;

final class PlatformRestrictionRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['action' => ['required', Rule::enum(RestrictionAction::class)],
            'reason' => ['required', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_REASON_LENGTH],
            'password' => ['required', 'string', new PasswordByteLength], 'code' => ['nullable', 'string', 'digits:6']];
    }
}
