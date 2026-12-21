<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\ProductReviewLimits;

final class ProductReviewRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['rating' => ['required', 'integer', 'min:'.ProductReviewLimits::MINIMUM_RATING, 'max:'.ProductReviewLimits::MAXIMUM_RATING],
            'body' => ['required', 'string', 'max:'.ProductReviewLimits::MAXIMUM_BODY_LENGTH],
            'userId' => ['prohibited'], 'orderId' => ['prohibited']];
    }
}
