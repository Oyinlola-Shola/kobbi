<?php

declare(strict_types=1);

namespace App\Types;

final readonly class SignedMediaUploadGrant
{
    public function __construct(
        public string $visibility,
        public string $objectKey,
        public string $mimeType,
        public int $sizeInBytes,
        public int $maximumSizeInBytes,
        public int $expiresAt,
    ) {
    }
}
