<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\InventoryConstants;
use App\Constants\AuditConstants;

final class AdjustStoreInventoryRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'quantityChange' => ['required', 'integer', 'between:-'.InventoryConstants::MAXIMUM_ON_HAND_QUANTITY.','.InventoryConstants::MAXIMUM_ON_HAND_QUANTITY, 'not_in:0'],
            'reason' => ['required', 'string', 'min:'.AuditConstants::MINIMUM_REASON_LENGTH, 'max:'.AuditConstants::MAXIMUM_STOCK_ADJUSTMENT_REASON_LENGTH],
            ...$this->protectedAccountFields(),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $this->merge(['reason' => trim($this->input('reason'))]);
        }
    }
}
