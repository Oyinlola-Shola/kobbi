<?php

declare(strict_types=1);

namespace App\Validators;

final class StoreProductPublicationRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['published' => ['required', 'boolean']];
    }
}
