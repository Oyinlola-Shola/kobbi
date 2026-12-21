<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\StoreProductSortOrder;
use App\Services\Products\Dtos\PublicStoreProductFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PublicStoreProductsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'collection' => ['sometimes', 'nullable', 'string', 'max:140'],
            'on_sale' => ['sometimes', 'boolean'],
            'in_stock' => ['sometimes', 'boolean'],
            'max_price_minor' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'sort' => ['sometimes', Rule::enum(StoreProductSortOrder::class)],
        ];
    }

    public function filters(): PublicStoreProductFilters
    {
        $data = $this->validated();
        return new PublicStoreProductFilters(
            $data['collection'] ?? null,
            (bool) ($data['on_sale'] ?? false),
            (bool) ($data['in_stock'] ?? false),
            isset($data['max_price_minor']) ? (int) $data['max_price_minor'] : null,
            StoreProductSortOrder::from($data['sort'] ?? StoreProductSortOrder::Featured->value),
        );
    }
}
