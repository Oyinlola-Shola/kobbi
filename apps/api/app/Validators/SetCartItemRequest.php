<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CartLimits;

final class SetCartItemRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['quantity' => ['required', 'integer', 'min:1', 'max:'.CartLimits::MAXIMUM_ITEM_QUANTITY],
            'price' => ['prohibited'], 'storeId' => ['prohibited']];
    }
}
