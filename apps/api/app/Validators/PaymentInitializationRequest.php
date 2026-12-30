<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CheckoutLimits;

final class PaymentInitializationRequest extends OwnAccountRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotencyKey' => $this->header('Idempotency-Key')]);
    }

    public function rules(): array
    {
        return ['orderId' => ['required', 'uuid'], 'idempotencyKey' => ['required', 'string',
            'max:'.CheckoutLimits::MAXIMUM_IDEMPOTENCY_KEY_LENGTH]];
    }
}
