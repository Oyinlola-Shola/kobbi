<?php

declare(strict_types=1);

namespace App\Services\Media\Commands;

use App\Errors\ValidationErrorMessage;
use App\Enums\MediaFileStatus;
use App\Interfaces\MediaFileRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class CompleteMediaUploadCommand
{
    public function __construct(
        private MediaFileRepositoryInterface $mediaFileRepository,
        private MediaStorageInterface $mediaStorage,
    ) {
    }

    public function completeMediaUpload(User $user, string $mediaFileId): MediaFile
    {
        $mediaFile = $this->mediaFileRepository->findOwnedUpload($user, $mediaFileId) ?? abort(404);
        if ($mediaFile->status === MediaFileStatus::Uploaded) {
            return $mediaFile;
        }
        if ($mediaFile->status !== MediaFileStatus::Pending) {
            throw ValidationException::withMessages(['upload' => ValidationErrorMessage::MEDIA_UPLOAD_NOT_PENDING]);
        }
        if ($mediaFile->expires_at->isPast()) {
            $this->mediaFileRepository->markUploadFailed($mediaFile);
            throw ValidationException::withMessages(['upload' => ValidationErrorMessage::THE_UPLOAD_HAS_EXPIRED]);
        }
        if (! $this->mediaFileRepository->claimUploadForVerification($mediaFile)) {
            $currentUpload = $this->mediaFileRepository->findOwnedUpload($user, $mediaFileId) ?? abort(404);
            if ($currentUpload->status === MediaFileStatus::Uploaded) {
                return $currentUpload;
            }
            throw ValidationException::withMessages(['upload' => ValidationErrorMessage::THE_UPLOAD_IS_ALREADY_BEING_VERIFIED]);
        }
        $mediaFile->status = MediaFileStatus::Verifying;
        try {
            $metadata = $this->mediaStorage->getObjectMetadata($mediaFile->visibility, $mediaFile->upload_object_key);
            if ($metadata === null || $metadata->objectKey !== $mediaFile->upload_object_key
                || $metadata->sizeInBytes !== $mediaFile->expected_size || $metadata->mimeType !== $mediaFile->mime_type) {
                if ($metadata !== null) {
                    $this->mediaStorage->deleteObject($mediaFile->visibility, $mediaFile->upload_object_key);
                }
                $this->mediaFileRepository->markUploadFailed($mediaFile);
                throw ValidationException::withMessages(['upload' => ValidationErrorMessage::THE_UPLOADED_OBJECT_FAILED_VERIFICATION]);
            }
            $this->mediaStorage->promoteUploadObject($mediaFile->visibility, $mediaFile->upload_object_key, $mediaFile->object_key);
            $finalMetadata = $this->mediaStorage->getObjectMetadata($mediaFile->visibility, $mediaFile->object_key);
            if ($finalMetadata === null || $finalMetadata->sizeInBytes !== $mediaFile->expected_size
                || $finalMetadata->mimeType !== $mediaFile->mime_type) {
                if ($finalMetadata !== null) {
                    $this->mediaStorage->deleteObject($mediaFile->visibility, $mediaFile->object_key);
                }
                $this->mediaFileRepository->markUploadFailed($mediaFile);
                throw ValidationException::withMessages(['upload' => ValidationErrorMessage::THE_PROMOTED_OBJECT_FAILED_VERIFICATION]);
            }
            $completedUpload = $this->mediaFileRepository->markUploadComplete($mediaFile, $finalMetadata->sizeInBytes);
        } catch (Throwable $exception) {
            $this->mediaFileRepository->markUploadFailed($mediaFile);
            throw $exception;
        }
        if ($completedUpload->status !== MediaFileStatus::Uploaded) {
            throw ValidationException::withMessages(['upload' => ValidationErrorMessage::MEDIA_UPLOAD_NOT_PENDING]);
        }
        return $completedUpload;
    }
}
