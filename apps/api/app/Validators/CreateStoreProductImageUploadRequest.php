<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\MediaUploadLimits;
use Illuminate\Validation\Rule;

final class CreateStoreProductImageUploadRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'fileName' => ['required', 'string', 'max:'.MediaUploadLimits::MAXIMUM_FILE_NAME_LENGTH],
            'mimeType' => ['required', 'string', Rule::in(MediaUploadLimits::ALLOWED_IMAGE_MIME_TYPES)],
            'sizeBytes' => ['required', 'integer', 'min:1', 'max:'.MediaUploadLimits::MAXIMUM_FILE_SIZE_BYTES],
            'objectKey' => ['prohibited'],
            'visibility' => ['prohibited'],
            'storeId' => ['prohibited'],
        ];
    }
}
