<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\ProductLimits;

final class StoreProductRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.ProductLimits::MAXIMUM_NAME_LENGTH],
            'description' => ['required', 'string', 'max:'.ProductLimits::MAXIMUM_DESCRIPTION_LENGTH],
            'price' => ['required', 'array:amountMinor,currency'],
            'price.amountMinor' => ['required', 'integer', 'min:0', 'max:'.ProductLimits::MAXIMUM_PRICE_MINOR],
            'price.currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'compareAtMinor' => ['nullable', 'integer', 'gt:price.amountMinor', 'max:'.ProductLimits::MAXIMUM_PRICE_MINOR],
            'storeId' => ['prohibited'],
            'store_id' => ['prohibited'],
            'status' => ['prohibited'],
            'quantity' => ['prohibited'],
            'photoUrls' => ['prohibited'],
            'imageMediaFileIds' => ['prohibited'],
        ];
    }
}
