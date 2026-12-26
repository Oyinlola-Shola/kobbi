<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\BachsProtocolConstants;
use App\Constants\PaginationLimits;
use Illuminate\Validation\Rule;

final class StoreWalletRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['currency' => ['sometimes', 'string', Rule::in(array_keys(BachsProtocolConstants::MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY))],
            'perPage' => ['sometimes', 'integer', 'min:'.PaginationLimits::MINIMUM_PER_PAGE, 'max:'.PaginationLimits::MAXIMUM_PER_PAGE]];
    }
}
