<?php

declare(strict_types=1);

namespace App\Validators;

use App\Rules\PasswordByteLength;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class ChangePasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'currentPassword' => ['required', 'string', new PasswordByteLength],
            'password' => ['required', 'string', 'confirmed', Password::min(12), new PasswordByteLength],
        ];
    }
}
