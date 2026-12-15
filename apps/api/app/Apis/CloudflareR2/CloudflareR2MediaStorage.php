<?php

declare(strict_types=1);

namespace App\Apis\CloudflareR2;

use App\Configs\MediaStorageConfiguration;
use App\Dtos\MediaStorage\SignedUploadUrl;
use App\Dtos\MediaStorage\StoredObjectMetadata;
use App\Enums\MediaVisibility;
use App\Interfaces\MediaStorageInterface;
use DateTimeImmutable;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Filesystem\FilesystemAdapter;

final readonly class CloudflareR2MediaStorage implements MediaStorageInterface
{
    public function __construct(
        private FilesystemFactory $filesystemFactory,
        private MediaStorageConfiguration $mediaStorageConfiguration,
    ) {
    }

    public function createSignedUploadUrl(
        MediaVisibility $mediaVisibility,
        string $objectKey,
        string $mimeType,
        DateTimeImmutable $expiresAt,
    ): SignedUploadUrl {
        $temporaryUpload = $this->getDiskForVisibility($mediaVisibility)
            ->temporaryUploadUrl($objectKey, $expiresAt, ['ContentType' => $mimeType]);

        return new SignedUploadUrl($temporaryUpload['url'], $temporaryUpload['headers'], $expiresAt);
    }

    public function promoteUploadObject(MediaVisibility $mediaVisibility, string $temporaryObjectKey, string $finalObjectKey): void
    {
        $this->getDiskForVisibility($mediaVisibility)->copy($temporaryObjectKey, $finalObjectKey);
    }

    public function createSignedDownloadUrl(string $objectKey, DateTimeImmutable $expiresAt): string
    {
        return $this->getDiskForVisibility(MediaVisibility::Private)->temporaryUrl($objectKey, $expiresAt);
    }

    public function getPublicMediaUrl(string $objectKey): string
    {
        return $this->getDiskForVisibility(MediaVisibility::Public)->url($objectKey);
    }

    public function getObjectMetadata(MediaVisibility $mediaVisibility, string $objectKey): ?StoredObjectMetadata
    {
        $disk = $this->getDiskForVisibility($mediaVisibility);

        if (! $disk->exists($objectKey)) {
            return null;
        }

        return new StoredObjectMetadata($objectKey, $disk->size($objectKey), (string) $disk->mimeType($objectKey));
    }

    public function deleteObject(MediaVisibility $mediaVisibility, string $objectKey): void
    {
        $this->getDiskForVisibility($mediaVisibility)->delete($objectKey);
    }

    private function getDiskForVisibility(MediaVisibility $mediaVisibility): FilesystemAdapter
    {
        $diskName = match ($mediaVisibility) {
            MediaVisibility::Public => $this->mediaStorageConfiguration->getPublicMediaDiskName(),
            MediaVisibility::Private => $this->mediaStorageConfiguration->getPrivateMediaDiskName(),
        };

        return $this->filesystemFactory->disk($diskName);
    }
}
