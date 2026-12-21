<?php

declare(strict_types=1);

namespace App\Validators;

final class RiskHoldRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['orderId' => ['nullable', 'uuid'], 'reason' => ['required', 'string', 'max:2000']];
    }
}
