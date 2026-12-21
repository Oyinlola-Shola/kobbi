<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\ProductImageLimits;

final class ReplaceProductImagesRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'mediaFileIds' => ['present', 'array', 'list', 'max:'.ProductImageLimits::MAXIMUM_IMAGES],
            'mediaFileIds.*' => ['required', 'uuid', 'distinct'],
        ];
    }
}
