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
use RuntimeException;

final readonly class CloudflareR2MediaStorage implements MediaStorageInterface
{
    public function __construct(
        private FilesystemFactory $filesystemFactory,
        private MediaStorageConfiguration $mediaStorageConfiguration,
    ) {}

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

        return new StoredObjectMetadata($objectKey, $disk->size($objectKey), $this->detectMimeType($disk, $objectKey));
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

    private function detectMimeType(FilesystemAdapter $disk, string $objectKey): string
    {
        $stream = $disk->readStream($objectKey);
        if (! is_resource($stream)) {
            throw new RuntimeException('Stored media could not be inspected.');
        }

        try {
            $bytes = fread($stream, 8192);
        } finally {
            fclose($stream);
        }
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes === false ? '' : $bytes);

        return is_string($mimeType) ? $mimeType : 'application/octet-stream';
    }
}
