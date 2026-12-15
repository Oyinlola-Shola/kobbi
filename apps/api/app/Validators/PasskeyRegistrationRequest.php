<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountLimits;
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
            'credential.id' => ['required', 'string', 'max:1400'],
            'credential.rawId' => ['required', 'string', 'max:1400'],
            'credential.type' => ['required', 'in:public-key'],
            'credential.response' => ['required', 'array'],
            'credential.response.clientDataJSON' => ['required', 'string', 'max:16384'],
            'credential.response.attestationObject' => ['required', 'string', 'max:65536'],
            'label' => ['required', 'string', 'max:'.UserAccountLimits::MAXIMUM_AUTHENTICATOR_LABEL_LENGTH],
        ];
    }
}
