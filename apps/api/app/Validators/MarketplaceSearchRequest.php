<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\MarketplaceSearchLimits;
use Illuminate\Foundation\Http\FormRequest;

final class MarketplaceSearchRequest extends FormRequest
{
    public function rules(): array
    {
        return ['q' => ['required', 'string', 'min:'.MarketplaceSearchLimits::MINIMUM_QUERY_LENGTH,
            'max:'.MarketplaceSearchLimits::MAXIMUM_QUERY_LENGTH], 'page' => ['sometimes', 'integer', 'min:1'],
            'store' => ['sometimes', 'string', 'max:'.MarketplaceSearchLimits::MAXIMUM_QUERY_LENGTH]];
    }
}
