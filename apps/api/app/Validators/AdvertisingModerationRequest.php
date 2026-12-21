<?php

declare(strict_types=1);

namespace App\Validators;

final class AdvertisingModerationRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['approved' => ['required', 'boolean'], 'reason' => ['required', 'string', 'max:2000']];
    }
}
