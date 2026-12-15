<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountLimits;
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
            'credential.id' => ['required', 'string', 'max:1400'],
            'credential.rawId' => ['required', 'string', 'max:1400'],
            'credential.type' => ['required', 'in:public-key'],
            'credential.response' => ['required', 'array'],
            'credential.response.clientDataJSON' => ['required', 'string', 'max:16384'],
            'credential.response.authenticatorData' => ['required', 'string', 'max:8192'],
            'credential.response.signature' => ['required', 'string', 'max:4096'],
            'credential.response.userHandle' => ['required', 'string', 'max:128'],
            'deviceName' => [$this->route('mode') === 'token' ? 'required' : 'nullable', 'string', 'max:'.UserAccountLimits::MAXIMUM_DEVICE_NAME_LENGTH],
        ];
    }
}
