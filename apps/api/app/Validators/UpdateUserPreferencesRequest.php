<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountFields;
use App\Constants\UserAccountLimits;
use App\Constants\UserAccountValidation;
use App\Enums\UserDisplayTheme;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class UpdateUserPreferencesRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'language' => ['sometimes', 'required', 'string', 'max:'.UserAccountLimits::MAXIMUM_LANGUAGE_LENGTH, 'regex:'.UserAccountValidation::LANGUAGE_PATTERN],
            'displayTheme' => ['sometimes', 'required', Rule::enum(UserDisplayTheme::class)],
            'emailNotifications' => ['sometimes', 'required', 'boolean'],
            'pushNotifications' => ['sometimes', 'required', 'boolean'],
            ...$this->protectedAccountFields(),
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->requireUpdateFields($validator, array_keys(UserAccountFields::PREFERENCE_COLUMNS))];
    }
}
