<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\ProductReviewStatus;
use Illuminate\Validation\Rule;

final class ProductReviewModerationRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(ProductReviewStatus::class)], 'reason' => ['required', 'string', 'max:2000']];
    }
}
