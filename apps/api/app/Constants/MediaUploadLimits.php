<?php

declare(strict_types=1);

namespace App\Constants;

final class MediaUploadLimits
{
    public const int MAXIMUM_FILE_SIZE_BYTES = 8_388_608;

    public const int SIGNED_URL_EXPIRY_MINUTES = 10;

    public const int MAXIMUM_FILE_NAME_LENGTH = 255;

    public const array ALLOWED_IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
}
