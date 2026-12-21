<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\ProductLimits;

final class StoreProductVariantRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:'.ProductLimits::MAXIMUM_NAME_LENGTH],
            'storeId' => ['prohibited'], 'quantity' => ['prohibited']];
    }
}
