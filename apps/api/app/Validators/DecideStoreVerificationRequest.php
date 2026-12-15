<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\AuditConstants;
use App\Enums\StoreVerificationSubmissionStatus;
use Illuminate\Validation\Rule;

final class DecideStoreVerificationRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in([
                StoreVerificationSubmissionStatus::Approved->value,
                StoreVerificationSubmissionStatus::Rejected->value,
            ])],
            'reason' => ['required', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_REASON_LENGTH],
            ...$this->protectedAccountFields(),
        ];
    }
}
