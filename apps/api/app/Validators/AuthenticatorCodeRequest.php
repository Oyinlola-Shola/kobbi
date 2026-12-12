<?php

declare(strict_types=1);

namespace App\Validators;

use App\Rules\PasswordByteLength;
use Illuminate\Foundation\Http\FormRequest;

final class AuthenticatorCodeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
            'password' => [$this->isMethod('delete') ? 'required' : 'prohibited', 'string', new PasswordByteLength],
        ];
    }
}
