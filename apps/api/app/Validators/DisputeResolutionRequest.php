<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\AuditConstants;
use App\Rules\PasswordByteLength;

final class DisputeResolutionRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['resolution' => ['required', 'in:seller,buyer'], 'reason' => ['required', 'string',
            'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_REASON_LENGTH],
            'password' => ['required', 'string', new PasswordByteLength], 'code' => ['nullable', 'string', 'digits:6']];
    }
}
