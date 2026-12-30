<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CatalogueComparisonLimits;
use Illuminate\Foundation\Http\FormRequest;

final class ProductComparisonRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'productIds' => ['required', 'array', 'min:'.CatalogueComparisonLimits::MINIMUM_PRODUCTS,
                'max:'.CatalogueComparisonLimits::MAXIMUM_PRODUCTS],
            'productIds.*' => ['required', 'uuid', 'distinct'],
        ];
    }
}
