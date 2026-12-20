<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CatalogueLimits;
use App\Constants\InventoryConstants;
use App\Constants\AuditConstants;

final class UpdateProductDraftRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:'.CatalogueLimits::MINIMUM_NAME_LENGTH, 'max:'.CatalogueLimits::MAXIMUM_PRODUCT_NAME_LENGTH],
            'description' => ['required', 'string', 'max:'.CatalogueLimits::MAXIMUM_PRODUCT_DESCRIPTION_LENGTH],
            'price' => ['required', 'array:amountMinor,currency'],
            'price.amountMinor' => ['required', 'integer', 'min:1'],
            'price.currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'quantity' => ['required', 'integer', 'min:0', 'max:'.InventoryConstants::MAXIMUM_ON_HAND_QUANTITY],
            'quantityChangeReason' => ['sometimes', 'nullable', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_STOCK_ADJUSTMENT_REASON_LENGTH],
            'categoryId' => ['sometimes', 'nullable', 'uuid'],
            'brandId' => ['sometimes', 'nullable', 'uuid'],
            'photoMediaFileIds' => ['sometimes', 'array', 'min:1', 'max:'.CatalogueLimits::MAXIMUM_PRODUCT_IMAGES],
            'photoMediaFileIds.*' => ['required', 'uuid', 'distinct'],
            'attributes' => ['sometimes', 'array', 'max:'.CatalogueLimits::MAXIMUM_PRODUCT_ATTRIBUTES],
            'attributes.*.attributeId' => ['required', 'uuid', 'distinct'],
            'attributes.*.value' => ['required', 'string', 'max:'.CatalogueLimits::MAXIMUM_ATTRIBUTE_VALUE_LENGTH],
            ...$this->protectedAccountFields(),
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'description'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

}
