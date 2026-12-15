<?php

declare(strict_types=1);

namespace App\Constants;

final class MediaUploadConstants
{
    public const array ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

    public const int MINIMUM_UPLOAD_BYTES = 1;

    public const int MAXIMUM_IMAGE_AND_ATTACHMENT_BYTES = 8_000_000;

    public const int MAXIMUM_VERIFICATION_BYTES = 10_000_000;

    public const int MAXIMUM_MIME_TYPE_LENGTH = 100;

    public const int MAXIMUM_FILE_NAME_LENGTH = 255;

    public const int MAXIMUM_VERIFICATION_FILES = 5;

    public const int MAXIMUM_PURPOSE_LENGTH = 48;

    public const int MAXIMUM_OWNER_TYPE_LENGTH = 16;
}
