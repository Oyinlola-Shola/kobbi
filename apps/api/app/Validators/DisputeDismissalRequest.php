<?php

declare(strict_types=1);

namespace App\Validators;

final class DisputeDismissalRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:500']];
    }
}
