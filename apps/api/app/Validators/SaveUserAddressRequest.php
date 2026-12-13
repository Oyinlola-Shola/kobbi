<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountFields;
use App\Constants\UserAccountLimits;
use App\Constants\UserAccountValidation;
use Illuminate\Validation\Validator;

final class SaveUserAddressRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        $presence = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'recipientName' => [$presence, 'required', 'string', 'max:'.UserAccountLimits::MAXIMUM_NAME_LENGTH],
            'phoneNumber' => ['sometimes', 'nullable', 'string', 'max:'.UserAccountLimits::MAXIMUM_PHONE_NUMBER_LENGTH],
            'addressLine1' => [$presence, 'required', 'string', 'max:'.UserAccountLimits::MAXIMUM_ADDRESS_LINE_LENGTH],
            'addressLine2' => ['sometimes', 'nullable', 'string', 'max:'.UserAccountLimits::MAXIMUM_ADDRESS_LINE_LENGTH],
            'city' => [$presence, 'required', 'string', 'max:'.UserAccountLimits::MAXIMUM_CITY_OR_REGION_LENGTH],
            'region' => ['sometimes', 'nullable', 'string', 'max:'.UserAccountLimits::MAXIMUM_CITY_OR_REGION_LENGTH],
            'postalCode' => ['sometimes', 'nullable', 'string', 'max:'.UserAccountLimits::MAXIMUM_POSTAL_CODE_LENGTH],
            'countryCode' => [$presence, 'required', 'string', 'regex:'.UserAccountValidation::COUNTRY_CODE_PATTERN],
            ...$this->protectedAccountFields(),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->isMethod('PATCH')) {
                $this->requireUpdateFields($validator, array_keys(UserAccountFields::ADDRESS_COLUMNS));
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('countryCode'))) {
            $this->merge(['countryCode' => strtoupper(trim($this->input('countryCode')))]);
        }
    }
}
