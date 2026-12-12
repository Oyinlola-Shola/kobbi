<?php

declare(strict_types=1);

namespace App\Validators;

use Illuminate\Foundation\Http\FormRequest;

final class PasskeyRegistrationRequest extends FormRequest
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
            'label' => ['required', 'string', 'max:100'],
        ];
    }
}
