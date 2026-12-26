<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\AuditConstants;
use Illuminate\Validation\Rule;

final class AdvertisingModerationRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::in(['approved', 'rejected'])], 'reason' => ['required', 'string',
            'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_REASON_LENGTH]];
    }
}
