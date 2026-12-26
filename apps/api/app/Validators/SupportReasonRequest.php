<?php

declare(strict_types=1);

namespace App\Validators;

final class SupportReasonRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:1000']];
    }
}
