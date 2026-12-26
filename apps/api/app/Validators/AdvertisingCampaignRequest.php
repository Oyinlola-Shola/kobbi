<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\AdvertisingLimits;
use App\Constants\BachsProtocolConstants;
use App\Constants\CatalogueLimits;
use Illuminate\Validation\Rule;

final class AdvertisingCampaignRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['productId' => ['required', 'uuid'], 'name' => ['required', 'string',
            'min:'.CatalogueLimits::MINIMUM_NAME_LENGTH, 'max:'.CatalogueLimits::MAXIMUM_STANDARD_NAME_LENGTH],
            'budgetMinor' => ['required', 'integer', 'min:1', 'max:'.AdvertisingLimits::MAXIMUM_BUDGET_MINOR],
            'currency' => ['required', Rule::in(array_keys(BachsProtocolConstants::MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY))]];
    }
}
