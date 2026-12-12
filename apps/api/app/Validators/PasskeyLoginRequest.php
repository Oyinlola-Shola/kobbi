<?php

declare(strict_types=1);

namespace App\Validators;

use Illuminate\Foundation\Http\FormRequest;

final class PasskeyLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'challengeId' => ['required', 'uuid'],
            'credential' => ['required', 'array'],
            'deviceName' => [$this->route('mode') === 'token' ? 'required' : 'nullable', 'string', 'max:100'],
        ];
    }
}
