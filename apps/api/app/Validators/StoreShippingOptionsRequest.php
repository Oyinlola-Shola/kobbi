<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\ProductLimits;

final class StoreShippingOptionsRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'options' => ['present', 'array', 'list'],
            'options.*.id' => ['sometimes', 'uuid', 'distinct'],
            'options.*.name' => ['required', 'string', 'max:'.ProductLimits::MAXIMUM_NAME_LENGTH],
            'options.*.price' => ['required', 'array:amountMinor,currency'],
            'options.*.price.amountMinor' => ['required', 'integer', 'min:0', 'max:'.ProductLimits::MAXIMUM_PRICE_MINOR],
            'options.*.price.currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
        ];
    }
}
