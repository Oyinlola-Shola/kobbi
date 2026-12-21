<?php

declare(strict_types=1);

namespace App\Services\Media\Commands;

use App\Constants\MediaUploadLimits;
use App\Enums\MediaFileStatus;
use App\Errors\MediaUploadUnavailableException;
use App\Errors\MediaUploadVerificationFailedException;
use App\Interfaces\MediaFileRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use App\Models\MediaFile;
use Throwable;

final readonly class CompleteStoreProductImageUploadCommand
{
    public function __construct(
        private MediaFileRepositoryInterface $mediaFiles,
        private MediaStorageInterface $storage,
    ) {}

    public function completeStoreProductImageUpload(string $storeId, string $mediaFileId): MediaFile
    {
        $media = $this->mediaFiles->findStoreMedia($storeId, $mediaFileId);
        if ($media->status === MediaFileStatus::Uploaded) {
            return $media;
        }
        if ($media->status !== MediaFileStatus::Pending || $media->created_at->addMinutes(
            MediaUploadLimits::SIGNED_URL_EXPIRY_MINUTES,
        )->isPast()) {
            $this->invalidateUpload($media);
            throw new MediaUploadVerificationFailedException;
        }

        try {
            $metadata = $this->storage->getObjectMetadata($media->visibility, $media->object_key);
        } catch (Throwable) {
            throw new MediaUploadUnavailableException;
        }
        if ($metadata === null || $metadata->sizeInBytes !== $media->expected_size_bytes
            || $metadata->mimeType !== $media->mime_type || $metadata->sizeInBytes > MediaUploadLimits::MAXIMUM_FILE_SIZE_BYTES) {
            $this->invalidateUpload($media);
            throw new MediaUploadVerificationFailedException;
        }

        return $this->mediaFiles->finishStoreMediaUpload($storeId, $mediaFileId, $metadata->sizeInBytes);
    }

    private function invalidateUpload(MediaFile $media): void
    {
        try {
            $this->storage->deleteObject($media->visibility, $media->object_key);
        } catch (Throwable) {
            $this->mediaFiles->failStoreMediaUpload($media->store_id, $media->id);
            throw new MediaUploadUnavailableException;
        }
        $this->mediaFiles->failStoreMediaUpload($media->store_id, $media->id);
    }
}
