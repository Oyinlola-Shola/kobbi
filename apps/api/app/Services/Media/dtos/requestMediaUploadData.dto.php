<?php

declare(strict_types=1);

namespace App\Services\Media\Dtos;

use App\Enums\MediaPurpose;
use App\Enums\MediaOwnerType;

final readonly class RequestMediaUploadData
{
    public function __construct(
        public MediaPurpose $purpose,
        public MediaOwnerType $ownerType,
        public string $ownerId,
        public string $fileName,
        public string $mimeType,
        public int $sizeInBytes,
    ) {
    }
}
