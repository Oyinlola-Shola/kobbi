<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\MediaFile;
use App\Models\Store;
use App\Models\User;
use App\Services\Media\Dtos\RequestMediaUploadData;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Enums\MediaOwnerType;
use Illuminate\Database\Eloquent\Collection;

interface MediaFileRepositoryInterface
{
    public function createPendingUpload(User $user, RequestMediaUploadData $data, Store|null $store, string $objectKey, string $uploadObjectKey, string $visibility, string $expiresAt): MediaFile;

    public function findOwnedUpload(User $user, string $mediaFileId): ?MediaFile;

    public function claimUploadForVerification(MediaFile $mediaFile): bool;

    public function markUploadComplete(MediaFile $mediaFile, int $actualSize): MediaFile;

    public function markUploadFailed(MediaFile $mediaFile): void;

    public function attachStoreCover(MediaFile $mediaFile): void;

    public function findAttachableMediaFiles(MediaOwnerType $ownerType, string $ownerId, array $mediaFileIds, MediaPurpose $mediaPurpose, MediaVisibility $mediaVisibility): Collection;

    public function findAuthorizedStore(User $user, string $storeId): ?Store;

    public function claimExpiredUploads(int $limit): array;

    public function clearUploadObjectKey(MediaFile $mediaFile): void;

    public function findPrivateUploadForAuthorizedUser(User $user, string $mediaFileId): ?MediaFile;

    public function findPrivateVerificationEvidenceForReviewer(string $mediaFileId): ?MediaFile;

    public function claimStoreMediaRemoval(User $user, string $storeId, string $mediaFileId): MediaFile;

    public function claimStoreVerificationEvidenceRemoval(User $user, string $storeId, string $mediaFileId): MediaFile;

    public function deleteClaimedStoreMedia(MediaFile $mediaFile): void;
}
