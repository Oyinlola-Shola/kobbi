<?php

declare(strict_types=1);

namespace App\Apis\CloudflareR2;

use App\Configs\MediaStorageConfiguration;
use App\Dtos\MediaStorage\SignedUploadUrl;
use App\Dtos\MediaStorage\StoredObjectMetadata;
use App\Errors\ValidationErrorMessage;
use App\Enums\MediaVisibility;
use App\Constants\MediaUploadConstants;
use App\Enums\MediaPurpose;
use App\Enums\MediaOwnerType;
use App\Interfaces\MediaStorageInterface;
use App\Types\SignedMediaUploadGrant;
use DateTimeImmutable;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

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
        int $sizeInBytes,
        DateTimeImmutable $expiresAt,
    ): SignedUploadUrl {
        $purpose = explode('/', $objectKey)[2] ?? '';
        $mediaPurpose = MediaPurpose::tryFrom($purpose);
        $keyParts = explode('/', $objectKey);
        if ($sizeInBytes < MediaUploadConstants::MINIMUM_UPLOAD_BYTES
            || $mediaPurpose === null
            || $sizeInBytes > $mediaPurpose->maximumUploadBytes()
            || ! $this->hasValidObjectKey($keyParts, $mediaPurpose)
            || ! in_array($mimeType, MediaUploadConstants::ALLOWED_MIME_TYPES, true)
            || ($mediaPurpose->isPublicImage() !== str_starts_with($mimeType, 'image/'))
            || ($mediaPurpose->isPublicImage() !== ($mediaVisibility === MediaVisibility::Public))) {
            throw ValidationException::withMessages(['upload' => ValidationErrorMessage::THE_REQUESTED_UPLOAD_IS_NOT_ALLOWED]);
        }
        $secret = $this->mediaStorageConfiguration->getUploadGrantSecret();
        $gatewayUrl = $this->mediaStorageConfiguration->getUploadGatewayUrl();
        if (strlen($secret) < 32 || $gatewayUrl === '') {
            throw ValidationException::withMessages(['upload' => ValidationErrorMessage::MEDIA_UPLOAD_STORAGE_NOT_CONFIGURED]);
        }
        $grant = $this->createGrant($mediaVisibility, $objectKey, $mimeType, $sizeInBytes, $mediaPurpose, $expiresAt);
        $payload = $this->encodeBase64Url(json_encode($grant, JSON_THROW_ON_ERROR));
        $signature = $this->encodeBase64Url(hash_hmac('sha256', $payload, $secret, true));
        $uploadUrl = $gatewayUrl.'/v1/uploads/'.$payload.'.'.$signature;

        return new SignedUploadUrl($uploadUrl, ['Content-Type' => $mimeType], Carbon::instance($expiresAt));
    }

    private function createGrant(
        MediaVisibility $mediaVisibility,
        string $objectKey,
        string $mimeType,
        int $sizeInBytes,
        MediaPurpose $mediaPurpose,
        DateTimeImmutable $expiresAt,
    ): SignedMediaUploadGrant {
        return new SignedMediaUploadGrant(
            $mediaVisibility->value,
            $objectKey,
            $mimeType,
            $sizeInBytes,
            $mediaPurpose->maximumUploadBytes(),
            $expiresAt->getTimestamp(),
        );
    }

    private function hasValidObjectKey(array $keyParts, MediaPurpose $mediaPurpose): bool
    {
        $ownerPrefix = $keyParts[0] ?? '';
        $expectedOwnerPrefix = $mediaPurpose->requiresStoreOwner() ? 'stores' : null;
        $validOwnerPrefix = $expectedOwnerPrefix === null
            ? in_array($ownerPrefix, ['stores', 'users'], true)
            : $ownerPrefix === $expectedOwnerPrefix;
        return count($keyParts) === 5
            && $validOwnerPrefix
            && $this->isUuid($keyParts[1] ?? '')
            && $this->isUuid($keyParts[3] ?? '')
            && ($keyParts[4] ?? '') === 'pending';
    }

    private function isUuid(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $value) === 1;
    }

    private function encodeBase64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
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
