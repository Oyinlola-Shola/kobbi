<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CheckoutLimits;

final class CheckoutRequest extends OwnAccountRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotencyKey' => $this->header('Idempotency-Key')]);
    }

    public function rules(): array
    {
        return ['cartId' => ['required', 'uuid'], 'deliveryOptionId' => ['required', 'uuid'],
            'deliveryAddressId' => ['required', 'uuid'],
            'idempotencyKey' => ['required', 'string', 'min:'.CheckoutLimits::MINIMUM_IDEMPOTENCY_KEY_LENGTH,
                'max:'.CheckoutLimits::MAXIMUM_IDEMPOTENCY_KEY_LENGTH],
            'price' => ['prohibited'], 'storeId' => ['prohibited']];
    }
}
