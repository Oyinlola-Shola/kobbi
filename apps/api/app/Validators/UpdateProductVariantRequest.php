<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CatalogueLimits;
use App\Constants\InventoryConstants;
use App\Constants\AuditConstants;

final class UpdateProductVariantRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:'.CatalogueLimits::MINIMUM_NAME_LENGTH, 'max:'.CatalogueLimits::MAXIMUM_STANDARD_NAME_LENGTH],
            'sku' => ['present', 'nullable', 'string', 'max:'.CatalogueLimits::MAXIMUM_SKU_LENGTH, 'regex:/^[A-Za-z0-9._-]+$/'],
            'price' => ['required', 'array:amountMinor,currency'],
            'price.amountMinor' => ['required', 'integer', 'min:1'],
            'price.currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'compareAtPriceMinor' => ['sometimes', 'nullable', 'integer', 'gt:price.amountMinor'],
            'quantity' => ['required', 'integer', 'min:0', 'max:'.InventoryConstants::MAXIMUM_ON_HAND_QUANTITY],
            'quantityChangeReason' => ['sometimes', 'nullable', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_STOCK_ADJUSTMENT_REASON_LENGTH],
            ...$this->protectedAccountFields(),
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'sku', 'quantityChangeReason'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }
}
