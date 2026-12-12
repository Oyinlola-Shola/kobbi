<?php

declare(strict_types=1);

namespace App\Validators;

use Illuminate\Foundation\Http\FormRequest;

final class AccountTokenRequest extends FormRequest
{
    public function rules(): array
    {
        return ['token' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/']];
    }
}
