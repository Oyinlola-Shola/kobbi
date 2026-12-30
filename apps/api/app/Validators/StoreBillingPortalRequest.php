<?php

declare(strict_types=1);

namespace App\Validators;

use App\Rules\PasswordByteLength;

final class StoreBillingPortalRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['password' => ['required', 'string', new PasswordByteLength], 'code' => ['nullable', 'string', 'digits:6']];
    }
}
