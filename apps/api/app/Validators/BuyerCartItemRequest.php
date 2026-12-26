<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CartLimits;

final class BuyerCartItemRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'variantId' => ['required', 'uuid'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartLimits::MAXIMUM_QUANTITY],
        ];
    }
}
