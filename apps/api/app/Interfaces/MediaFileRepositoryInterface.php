<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Models\MediaFile;
use App\Models\User;

interface MediaFileRepositoryInterface
{
    public function createPendingStoreMedia(
        string $storeId,
        User $uploader,
        MediaPurpose $purpose,
        string $fileName,
        string $objectKey,
        string $mimeType,
        int $expectedSizeBytes,
        MediaVisibility $visibility,
    ): MediaFile;

    public function findStoreMedia(string $storeId, string $mediaFileId): MediaFile;

    public function deletePendingStoreMedia(string $storeId, string $mediaFileId): void;

    public function finishStoreMediaUpload(string $storeId, string $mediaFileId, int $actualSizeBytes): MediaFile;

    public function failStoreMediaUpload(string $storeId, string $mediaFileId): void;
}
