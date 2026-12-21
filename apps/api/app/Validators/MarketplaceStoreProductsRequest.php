<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\StoreProductSortOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class MarketplaceStoreProductsRequest extends FormRequest
{
    public function rules(): array
    {
        return ['sort' => ['sometimes', Rule::enum(StoreProductSortOrder::class)], 'collection' => ['sometimes', 'string', 'max:180'],
            'on_sale' => ['sometimes', 'boolean'], 'in_stock' => ['sometimes', 'boolean'],
            'max_price_minor' => ['sometimes', 'integer', 'min:0'], 'page' => ['sometimes', 'integer', 'min:1']];
    }
}
