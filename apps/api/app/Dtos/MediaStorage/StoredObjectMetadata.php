<?php

declare(strict_types=1);

namespace App\Dtos\MediaStorage;

final readonly class StoredObjectMetadata
{
    public function __construct(
        public string $objectKey,
        public int $sizeInBytes,
        public string $mimeType,
    ) {
    }
}
