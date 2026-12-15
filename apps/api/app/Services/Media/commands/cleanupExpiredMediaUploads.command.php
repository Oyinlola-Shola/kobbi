<?php

declare(strict_types=1);

namespace App\Services\Media\Commands;

use App\Constants\MaintenanceLimits;
use App\Enums\MediaFileStatus;
use App\Interfaces\MediaFileRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use Throwable;

final readonly class CleanupExpiredMediaUploadsCommand
{
    public function __construct(
        private MediaFileRepositoryInterface $mediaFileRepository,
        private MediaStorageInterface $mediaStorage,
    ) {
    }

    public function cleanupExpiredMediaUploads(int $limit = MaintenanceLimits::DEFAULT_BATCH_SIZE): int
    {
        $deletedCount = 0;
        $boundedLimit = min(MaintenanceLimits::MAXIMUM_BATCH_SIZE, max(MaintenanceLimits::MINIMUM_BATCH_SIZE, $limit));
        foreach ($this->mediaFileRepository->claimExpiredUploads($boundedLimit) as $mediaFile) {
            try {
                if ($mediaFile->upload_object_key !== null) {
                    $this->mediaStorage->deleteObject($mediaFile->visibility, $mediaFile->upload_object_key);
                }
                if ($mediaFile->status !== MediaFileStatus::Uploaded) {
                    $this->mediaStorage->deleteObject($mediaFile->visibility, $mediaFile->object_key);
                }
                if ($mediaFile->upload_object_key !== null) {
                    $this->mediaFileRepository->clearUploadObjectKey($mediaFile);
                }
                if ($mediaFile->status === MediaFileStatus::Deleting) {
                    $this->mediaFileRepository->deleteClaimedStoreMedia($mediaFile);
                }
                $deletedCount++;
            } catch (Throwable) {
                continue;
            }
        }
        return $deletedCount;
    }
}
