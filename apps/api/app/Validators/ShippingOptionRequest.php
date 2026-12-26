<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\BachsProtocolConstants;
use App\Constants\CatalogueLimits;
use Illuminate\Validation\Rule;

final class ShippingOptionRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:'.CatalogueLimits::MAXIMUM_STANDARD_NAME_LENGTH],
            'countryCode' => ['required', 'string', 'regex:/^[A-Z]{2}$/'],
            'priceMinor' => ['required', 'integer', 'min:0'],
            'currency' => ['required', Rule::in(array_keys(BachsProtocolConstants::MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY))],
            'active' => ['required', 'boolean']];
    }
}
