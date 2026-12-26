<?php

declare(strict_types=1);

namespace App\Validators;

use App\Configs\AdvertisingConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Constants\CatalogueLimits;
use Illuminate\Validation\Rule;

final class AdvertisingCampaignRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['productId' => ['required', 'uuid'], 'name' => ['required', 'string',
            'min:'.CatalogueLimits::MINIMUM_NAME_LENGTH, 'max:'.CatalogueLimits::MAXIMUM_STANDARD_NAME_LENGTH],
            'budgetMinor' => ['required', 'integer', 'min:1', ...($this->budgetLimit())],
            'currency' => ['required', Rule::in(array_keys(BachsProtocolConstants::MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY))]];
    }
    private function budgetLimit(): array
    {
        $maximum = app(AdvertisingConfiguration::class)->maximumBudget();

        return $maximum === null ? [] : ['max:'.$maximum];
    }
}
