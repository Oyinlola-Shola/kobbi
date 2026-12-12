<?php

declare(strict_types=1);

namespace App\Validators;

use App\Rules\PasswordByteLength;
use Illuminate\Foundation\Http\FormRequest;

final class PasskeyReauthenticationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['password' => ['required', 'string', new PasswordByteLength], 'code' => ['nullable', 'string', 'digits:6']];
    }
}
