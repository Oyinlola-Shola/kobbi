<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\MediaStorage\SignedUploadUrl;
use App\Dtos\MediaStorage\StoredObjectMetadata;
use App\Enums\MediaVisibility;
use DateTimeImmutable;

interface MediaStorageInterface
{
    public function createSignedUploadUrl(
        MediaVisibility $mediaVisibility,
        string $objectKey,
        string $mimeType,
        int $sizeInBytes,
        DateTimeImmutable $expiresAt,
    ): SignedUploadUrl;

    public function promoteUploadObject(MediaVisibility $mediaVisibility, string $temporaryObjectKey, string $finalObjectKey): void;

    public function createSignedDownloadUrl(string $objectKey, DateTimeImmutable $expiresAt): string;

    public function getPublicMediaUrl(string $objectKey): string;

    public function getObjectMetadata(MediaVisibility $mediaVisibility, string $objectKey): ?StoredObjectMetadata;

    public function deleteObject(MediaVisibility $mediaVisibility, string $objectKey): void;
}
