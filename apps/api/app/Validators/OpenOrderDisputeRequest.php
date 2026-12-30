<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\AuditConstants;
use App\Constants\DisputeLimits;

final class OpenOrderDisputeRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.DisputeLimits::MAXIMUM_REASON_LENGTH]];
    }
}
