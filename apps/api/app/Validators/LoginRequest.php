<?php

declare(strict_types=1);

namespace App\Validators;

use App\Rules\PasswordByteLength;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', new PasswordByteLength],
            'code' => ['sometimes', 'string', 'regex:/^[0-9]{6}$/'],
            'deviceName' => [$this->is('api/v1/auth/token') ? 'required' : 'prohibited', 'string', 'max:255'],
        ];
    }
}
