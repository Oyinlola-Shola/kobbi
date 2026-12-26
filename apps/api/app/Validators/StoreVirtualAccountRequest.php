<?php

declare(strict_types=1);

namespace App\Validators;

final class StoreVirtualAccountRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['details' => ['sometimes', 'boolean']];
    }
}
