<?php

declare(strict_types=1);

namespace App\Services\Media\Commands;

use App\Constants\MediaUploadLimits;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Errors\MediaUploadUnavailableException;
use App\Interfaces\MediaFileRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Str;
use Throwable;

final readonly class CreateStoreProductImageUploadCommand
{
    public function __construct(
        private MediaFileRepositoryInterface $mediaFiles,
        private MediaStorageInterface $storage,
    ) {}

    public function createStoreProductImageUpload(
        string $storeId,
        User $uploader,
        string $fileName,
        string $mimeType,
        int $sizeBytes,
    ): array {
        $mediaId = (string) Str::uuid();
        $visibility = MediaVisibility::Public;
        $objectKey = 'stores/'.$storeId.'/products/uploads/'.$mediaId;
        $media = $this->mediaFiles->createPendingStoreMedia(
            $storeId, $uploader, MediaPurpose::ProductImage, basename($fileName),
            $objectKey, $mimeType, $sizeBytes, $visibility,
        );

        try {
            $expiresAt = new DateTimeImmutable('+'.MediaUploadLimits::SIGNED_URL_EXPIRY_MINUTES.' minutes');
            $signed = $this->storage->createSignedUploadUrl($visibility, $objectKey, $mimeType, $expiresAt);
        } catch (Throwable) {
            $this->mediaFiles->deletePendingStoreMedia($storeId, $media->id);
            throw new MediaUploadUnavailableException;
        }

        return [
            'mediaFileId' => $media->id,
            'uploadUrl' => $signed->uploadUrl,
            'headers' => $signed->requiredRequestHeaders,
            'expiresAt' => $signed->expiresAt->format(DATE_ATOM),
        ];
    }
}
