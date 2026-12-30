<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CatalogueSearchLimits;
use App\Constants\BachsProtocolConstants;
use App\Constants\PaginationLimits;
use App\Enums\StoreProductSortOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PublicProductSearchRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'min:2', 'max:'.CatalogueSearchLimits::MAXIMUM_QUERY_LENGTH],
            'store' => ['sometimes', 'string', 'max:'.CatalogueSearchLimits::MAXIMUM_STORE_SLUG_LENGTH],
            'category' => ['sometimes', 'string', 'max:'.CatalogueSearchLimits::MAXIMUM_STORE_SLUG_LENGTH],
            'brand' => ['sometimes', 'string', 'max:'.CatalogueSearchLimits::MAXIMUM_STORE_SLUG_LENGTH],
            'currency' => ['required_with:minPriceMinor,maxPriceMinor', Rule::requiredIf(fn (): bool => in_array($this->input('sort'), ['priceAscending', 'priceDescending'], true)), 'string', Rule::in(array_keys(BachsProtocolConstants::MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY))],
            'minPriceMinor' => ['sometimes', 'integer', 'min:0'],
            'maxPriceMinor' => ['sometimes', 'integer', 'min:0', 'gte:minPriceMinor'],
            'inStock' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', Rule::enum(StoreProductSortOrder::class)],
            'page' => ['sometimes', 'integer', 'min:1'],
            'perPage' => ['sometimes', 'integer', 'min:'.PaginationLimits::MINIMUM_PER_PAGE, 'max:'.PaginationLimits::MAXIMUM_PER_PAGE],
        ];
    }
}
