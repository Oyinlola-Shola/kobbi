<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CheckoutLimits;

final class AdvertisingFundingRequest extends OwnAccountRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotencyKey' => $this->header('Idempotency-Key')]);
    }

    public function rules(): array
    {
        return ['amountMinor' => ['required', 'integer', 'min:1'],
            'idempotencyKey' => ['required', 'string', 'max:'.CheckoutLimits::MAXIMUM_IDEMPOTENCY_KEY_LENGTH]];
    }
}
