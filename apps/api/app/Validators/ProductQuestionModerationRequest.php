<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\ProductQuestionStatus;
use App\Constants\AuditConstants;
use Illuminate\Validation\Rule;

final class ProductQuestionModerationRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::in([ProductQuestionStatus::Approved->value, ProductQuestionStatus::Rejected->value])],
            'reason' => ['required', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_REASON_LENGTH]];
    }
}
