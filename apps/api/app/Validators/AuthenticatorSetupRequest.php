<?php

declare(strict_types=1);

namespace App\Validators;

use App\Rules\PasswordByteLength;
use Illuminate\Foundation\Http\FormRequest;

final class AuthenticatorSetupRequest extends FormRequest
{
    public function rules(): array
    {
        return ['password' => ['required', 'string', new PasswordByteLength]];
    }
}
