<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\MediaUploadConstants;
use App\Enums\MediaOwnerType;
use App\Enums\MediaPurpose;
use Illuminate\Validation\Rules\Enum;

final class RequestMediaUploadRequest extends OwnAccountRequest
{
    public function rules(): array
    {
        return [
            'purpose' => ['required', 'string', 'max:'.MediaUploadConstants::MAXIMUM_PURPOSE_LENGTH, new Enum(MediaPurpose::class)],
            'ownerType' => ['required', 'string', 'max:'.MediaUploadConstants::MAXIMUM_OWNER_TYPE_LENGTH, new Enum(MediaOwnerType::class)],
            'ownerId' => ['required', 'uuid'],
            'fileName' => ['required', 'string', 'max:'.MediaUploadConstants::MAXIMUM_FILE_NAME_LENGTH],
            'mimeType' => ['required', 'string', 'max:'.MediaUploadConstants::MAXIMUM_MIME_TYPE_LENGTH],
            'sizeInBytes' => [
                'required', 'integer',
                'min:'.MediaUploadConstants::MINIMUM_UPLOAD_BYTES,
                'max:'.MediaUploadConstants::MAXIMUM_VERIFICATION_BYTES,
            ],
            ...$this->protectedAccountFields(),
        ];
    }
}
