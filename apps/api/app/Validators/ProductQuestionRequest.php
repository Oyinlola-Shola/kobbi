<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\ProductQuestionLimits;

final class ProductQuestionRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['question' => ['required', 'string', 'min:'.ProductQuestionLimits::MINIMUM_LENGTH,
            'max:'.ProductQuestionLimits::MAXIMUM_LENGTH]];
    }
}
