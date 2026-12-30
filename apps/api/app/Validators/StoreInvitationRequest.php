<?php

declare(strict_types=1);

namespace App\Validators;

final class StoreInvitationRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['token' => ['required', 'string', 'size:64']];
    }
}
