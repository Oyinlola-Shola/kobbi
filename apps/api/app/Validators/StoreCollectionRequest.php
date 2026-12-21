<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\ProductLimits;

final class StoreCollectionRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:'.ProductLimits::MAXIMUM_NAME_LENGTH],
            'published' => ['sometimes', 'boolean'], 'productIds' => ['sometimes', 'array', 'list'],
            'productIds.*' => ['required', 'uuid', 'distinct']];
    }
}
