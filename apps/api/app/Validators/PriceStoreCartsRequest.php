<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CartLimits;
use Illuminate\Foundation\Http\FormRequest;

final class PriceStoreCartsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'lines' => ['present', 'array', 'max:'.CartLimits::MAXIMUM_LINES],
            'lines.*' => ['array:productIdentifier,quantity'],
            'lines.*.productIdentifier' => ['required', 'uuid', 'distinct'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:'.CartLimits::MAXIMUM_QUANTITY],
        ];
    }
}
