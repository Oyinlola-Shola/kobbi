<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\OrderDisputeLimits;

final class AddOrderDisputeEvidenceRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:'.OrderDisputeLimits::MAXIMUM_EVIDENCE_LENGTH]];
    }
}
