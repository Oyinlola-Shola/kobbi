<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountLimits;
use App\Rules\PasswordByteLength;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class RegistrationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.UserAccountLimits::MAXIMUM_NAME_LENGTH],
            'email' => ['required', 'string', 'email', 'max:'.UserAccountLimits::MAXIMUM_EMAIL_LENGTH],
            'password' => ['required', 'string', 'confirmed', Password::min(12), new PasswordByteLength],
        ];
    }
}
