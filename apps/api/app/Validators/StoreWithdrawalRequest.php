<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CheckoutLimits;
use App\Rules\PasswordByteLength;
use App\Constants\BachsProtocolConstants;
use Illuminate\Validation\Rule;

final class StoreWithdrawalRequest extends OwnAccountRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotencyKey' => $this->header('Idempotency-Key')]);
    }

    public function rules(): array
    {
        return ['password' => ['required', 'string', new PasswordByteLength], 'code' => ['nullable', 'string', 'digits:6'],
            'amountMinor' => ['required', 'integer', 'min:1'], 'currency' => ['required', Rule::in([BachsProtocolConstants::STORE_CURRENCY])],
            'destinationId' => ['required', 'string', 'regex:/^pd_[A-Za-z0-9]+$/', 'max:120'],
            'idempotencyKey' => ['required', 'string', 'max:'.CheckoutLimits::MAXIMUM_IDEMPOTENCY_KEY_LENGTH]];
    }
}
