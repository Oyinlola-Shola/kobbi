<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountLimits;

final class UpdateUserProfileRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required_without:email', 'string', 'max:'.UserAccountLimits::MAXIMUM_NAME_LENGTH],
            'email' => ['required_without:name', 'string', 'email', 'max:'.UserAccountLimits::MAXIMUM_EMAIL_LENGTH],
            ...$this->protectedAccountFields(),
        ];
    }
}
