<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountLimits;
use App\Rules\PasswordByteLength;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class ResetPasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:'.UserAccountLimits::MAXIMUM_EMAIL_LENGTH],
            'token' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'password' => ['required', 'string', 'confirmed', Password::min(12), new PasswordByteLength],
        ];
    }
}
