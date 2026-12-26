<?php

declare(strict_types=1);

namespace App\Validators;

final class DisputeEvidenceRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return ['mediaFileId' => ['required', 'uuid']];
    }
}
