<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\OrderDisputeLimits;

final class OpenOrderDisputeRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:'.OrderDisputeLimits::MAXIMUM_REASON_LENGTH]];
    }
}
