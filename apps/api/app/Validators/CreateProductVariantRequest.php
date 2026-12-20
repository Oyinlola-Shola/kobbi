<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CatalogueLimits;
use App\Constants\InventoryConstants;

final class CreateProductVariantRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:'.CatalogueLimits::MINIMUM_NAME_LENGTH, 'max:'.CatalogueLimits::MAXIMUM_STANDARD_NAME_LENGTH],
            'sku' => ['sometimes', 'nullable', 'string', 'max:'.CatalogueLimits::MAXIMUM_SKU_LENGTH, 'regex:/^[A-Za-z0-9._-]+$/'],
            'price' => ['required', 'array:amountMinor,currency'],
            'price.amountMinor' => ['required', 'integer', 'min:1'],
            'price.currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'compareAtPriceMinor' => ['sometimes', 'nullable', 'integer', 'gt:price.amountMinor'],
            'quantity' => ['required', 'integer', 'min:0', 'max:'.InventoryConstants::MAXIMUM_ON_HAND_QUANTITY],
            ...$this->protectedAccountFields(),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
        if (is_string($this->input('sku'))) {
            $this->merge(['sku' => trim($this->input('sku'))]);
        }
    }
}
