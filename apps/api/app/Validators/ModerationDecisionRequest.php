<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\AuditConstants;
use App\Enums\ModerationDecision;
use Illuminate\Validation\Rule;

final class ModerationDecisionRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['decision' => ['required', Rule::enum(ModerationDecision::class)],
            'reason' => ['required', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_REASON_LENGTH]];
    }
}
