<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CatalogueSearchLimits;
use Illuminate\Foundation\Http\FormRequest;

final class SearchSuggestionsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['sometimes', 'nullable', 'string', 'max:'.CatalogueSearchLimits::MAXIMUM_QUERY_LENGTH],
            'store' => ['sometimes', 'nullable', 'string', 'max:'.CatalogueSearchLimits::MAXIMUM_STORE_SLUG_LENGTH],
        ];
    }
}
