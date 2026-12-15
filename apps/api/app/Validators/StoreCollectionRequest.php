<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CatalogueLimits;
final class StoreCollectionRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:'.CatalogueLimits::MINIMUM_NAME_LENGTH, 'max:'.CatalogueLimits::MAXIMUM_STANDARD_NAME_LENGTH],
            'description' => ['sometimes', 'nullable', 'string', 'max:'.CatalogueLimits::MAXIMUM_COLLECTION_DESCRIPTION_LENGTH],
            'productIds' => ['present', 'array', 'max:'.CatalogueLimits::MAXIMUM_COLLECTION_PRODUCTS],
            'productIds.*' => ['required', 'uuid', 'distinct'],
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
