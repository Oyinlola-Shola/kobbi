<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountLimits;
use Illuminate\Foundation\Http\FormRequest;

final class AccountEmailRequest extends FormRequest
{
    public function rules(): array
    {
        return ['email' => ['required', 'string', 'email', 'max:'.UserAccountLimits::MAXIMUM_EMAIL_LENGTH]];
    }
}
