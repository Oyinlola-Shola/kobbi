<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CheckoutLimits;

final class RequestWithdrawalRequest extends OwnAccountRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotencyKey' => $this->header('Idempotency-Key')]);
    }

    public function rules(): array
    {
        return ['destination' => ['required', 'string', 'max:150'], 'amountMinor' => ['required', 'integer', 'min:1'],
            'idempotencyKey' => ['required', 'string', 'min:'.CheckoutLimits::MINIMUM_IDEMPOTENCY_KEY_LENGTH,
                'max:'.CheckoutLimits::MAXIMUM_IDEMPOTENCY_KEY_LENGTH]];
    }
}
