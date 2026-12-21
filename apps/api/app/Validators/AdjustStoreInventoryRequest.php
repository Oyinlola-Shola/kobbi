<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\InventoryLimits;

final class AdjustStoreInventoryRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'delta' => ['required', 'integer', 'not_in:0', 'min:-'.InventoryLimits::MAXIMUM_ADJUSTMENT,
                'max:'.InventoryLimits::MAXIMUM_ADJUSTMENT],
            'reason' => ['required', 'string', 'max:'.InventoryLimits::MAXIMUM_REASON_LENGTH],
            'storeId' => ['prohibited'],
        ];
    }
}
