<?php

declare(strict_types=1);

namespace App\Validators;

final class SupportAssignmentRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['assigneeId' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:1000']];
    }
}
