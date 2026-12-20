<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\MediaUploadConstants;

final class SubmitStoreVerificationEvidenceRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'mediaFileIds' => ['required', 'array', 'min:1', 'max:'.MediaUploadConstants::MAXIMUM_VERIFICATION_FILES],
            'mediaFileIds.*' => ['required', 'uuid', 'distinct:strict'],
            ...$this->protectedAccountFields(),
        ];
    }
}
