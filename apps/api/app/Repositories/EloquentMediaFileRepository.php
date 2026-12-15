<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\MediaFileRepositoryInterface;
use App\Enums\MediaPurpose;
use App\Enums\MediaOwnerType;
use App\Enums\MediaFileStatus;
use App\Enums\MediaVisibility;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StoreVerificationSubmissionStatus;
use App\Errors\MediaStillAttachedException;
use App\Models\MediaFile;
use App\Models\ProductImage;
use App\Models\Store;
use App\Models\User;
use App\Services\Media\Dtos\RequestMediaUploadData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentMediaFileRepository implements MediaFileRepositoryInterface
{
    public function createPendingUpload(User $user, RequestMediaUploadData $data, Store|null $store, string $objectKey, string $uploadObjectKey, string $visibility, string $expiresAt): MediaFile
    {
        return MediaFile::query()->create([
            'user_id' => $user->id, 'store_id' => $store?->id, 'purpose' => $data->purpose->value,
            'owner_type' => $data->ownerType->value, 'owner_id' => $data->ownerId,
            'object_key' => $objectKey, 'upload_object_key' => $uploadObjectKey, 'visibility' => $visibility, 'mime_type' => $data->mimeType,
            'expected_size' => $data->sizeInBytes, 'status' => MediaFileStatus::Pending, 'expires_at' => $expiresAt,
        ]);
    }

    public function findOwnedUpload(User $user, string $mediaFileId): ?MediaFile
    {
        return MediaFile::query()->whereKey($mediaFileId)->where('user_id', $user->id)->first();
    }

    public function claimUploadForVerification(MediaFile $mediaFile): bool
    {
        return MediaFile::query()->whereKey($mediaFile->id)->where('status', MediaFileStatus::Pending->value)
            ->update(['status' => MediaFileStatus::Verifying->value, 'updated_at' => now()]) === 1;
    }

    public function markUploadComplete(MediaFile $mediaFile, int $actualSize): MediaFile
    {
        return DB::transaction(function () use ($mediaFile, $actualSize): MediaFile {
            $updated = MediaFile::query()->whereKey($mediaFile->id)->where('status', MediaFileStatus::Verifying->value)->update([
                'status' => MediaFileStatus::Uploaded->value, 'actual_size' => $actualSize, 'uploaded_at' => now(), 'updated_at' => now(),
            ]);
            $freshMediaFile = $mediaFile->refresh();
            if ($updated > 0 && $freshMediaFile->purpose === MediaPurpose::StoreCover->value) {
                $this->attachStoreCover($freshMediaFile);
            }
            return $freshMediaFile;
        });
    }

    public function markUploadFailed(MediaFile $mediaFile): void
    {
        MediaFile::query()->whereKey($mediaFile->id)->whereIn('status', [MediaFileStatus::Pending->value, MediaFileStatus::Verifying->value])
            ->update(['status' => MediaFileStatus::Failed->value, 'updated_at' => now()]);
    }

    public function attachStoreCover(MediaFile $mediaFile): void
    {
        Store::query()->whereKey($mediaFile->store_id)->update(['cover_media_file_id' => $mediaFile->id]);
    }

    public function findAttachableMediaFiles(
        MediaOwnerType $ownerType,
        string $ownerId,
        array $mediaFileIds,
        MediaPurpose $mediaPurpose,
        MediaVisibility $mediaVisibility,
    ): Collection {
        return MediaFile::query()->whereIn('id', $mediaFileIds)->where('owner_type', $ownerType->value)
            ->where('owner_id', $ownerId)->where('store_id', $ownerType === MediaOwnerType::Store ? $ownerId : null)
            ->where('purpose', $mediaPurpose->value)->where('visibility', $mediaVisibility->value)
            ->where('status', MediaFileStatus::Uploaded->value)->lockForUpdate()->get();
    }

    public function findAuthorizedStore(User $user, string $storeId): ?Store
    {
        return Store::query()->whereKey($storeId)->whereHas('memberships', fn ($query) => $query
            ->where('user_id', $user->id)->where('status', StoreMemberStatus::Active->value)
            ->where('role', StoreMemberRole::Owner->value))->first();
    }

    public function clearUploadObjectKey(MediaFile $mediaFile): void
    {
        MediaFile::query()->whereKey($mediaFile->id)->whereNotNull('upload_object_key')
            ->update(['upload_object_key' => null, 'updated_at' => now()]);
    }

    public function findPrivateUploadForAuthorizedUser(User $user, string $mediaFileId): ?MediaFile
    {
        return MediaFile::query()->whereKey($mediaFileId)
            ->where('visibility', MediaVisibility::Private->value)->where('status', MediaFileStatus::Uploaded->value)
            ->where(function ($query) use ($user): void {
                $query->where(fn ($userFileQuery) => $userFileQuery->whereNull('store_id')->where('user_id', $user->id))
                    ->orWhereHas('store', fn ($storeQuery) => $storeQuery
                        ->whereHas('memberships', fn ($memberQuery) => $memberQuery
                            ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
                            ->where('status', StoreMemberStatus::Active->value)));
            })->first();
    }

    public function findPrivateVerificationEvidenceForReviewer(string $mediaFileId): ?MediaFile
    {
        return MediaFile::query()->whereKey($mediaFileId)->where('purpose', MediaPurpose::StoreVerification->value)
            ->where('visibility', MediaVisibility::Private->value)->where('status', MediaFileStatus::Uploaded->value)
            ->whereHas('verificationSubmissions')->first();
    }

    public function claimStoreMediaRemoval(User $user, string $storeId, string $mediaFileId): MediaFile
    {
        return DB::transaction(function () use ($user, $storeId, $mediaFileId): MediaFile {
            $store = Store::query()->whereKey($storeId)->whereHas('memberships', fn ($membership) => $membership
                ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
                ->where('status', StoreMemberStatus::Active->value))
                ->lockForUpdate()->firstOrFail();
            $mediaFile = MediaFile::query()->whereKey($mediaFileId)->where('store_id', $store->id)
            ->where('visibility', MediaVisibility::Public->value)->whereIn('purpose', [
                    MediaPurpose::StoreCover->value, MediaPurpose::StoreLogo->value, MediaPurpose::ProductImage->value,
                ])->where('status', MediaFileStatus::Uploaded->value)->lockForUpdate()->firstOrFail();
            $isStoreCover = Store::query()->whereKey($storeId)->where('cover_media_file_id', $mediaFile->id)->exists();
            $isProductImage = ProductImage::query()->where('store_id', $storeId)->where('media_file_id', $mediaFile->id)->exists();
            if ($isStoreCover || $isProductImage) {
                throw new MediaStillAttachedException();
            }
            $mediaFile->forceFill(['status' => MediaFileStatus::Deleting])->save();
            return $mediaFile;
        });
    }

    public function claimStoreVerificationEvidenceRemoval(User $user, string $storeId, string $mediaFileId): MediaFile
    {
        return DB::transaction(function () use ($user, $storeId, $mediaFileId): MediaFile {
            $store = Store::query()->whereKey($storeId)->whereHas('memberships', fn ($membership) => $membership
                ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
                ->where('status', StoreMemberStatus::Active->value))
                ->lockForUpdate()->firstOrFail();
            $mediaFile = MediaFile::query()->whereKey($mediaFileId)->where('store_id', $store->id)
                ->where('user_id', $user->id)->where('purpose', MediaPurpose::StoreVerification->value)->where('visibility', MediaVisibility::Private->value)
                ->where('status', MediaFileStatus::Uploaded->value)->whereDoesntHave('verificationSubmissions', fn ($query) => $query
                    ->whereIn('status', [
                        StoreVerificationSubmissionStatus::PendingReview->value,
                        StoreVerificationSubmissionStatus::Approved->value,
                    ]))->lockForUpdate()->firstOrFail();
            $mediaFile->forceFill(['status' => MediaFileStatus::Deleting])->save();
            return $mediaFile;
        });
    }

    public function deleteClaimedStoreMedia(MediaFile $mediaFile): void
    {
        $claimedMediaFile = MediaFile::query()->whereKey($mediaFile->id)->where('store_id', $mediaFile->store_id)
            ->where('status', MediaFileStatus::Deleting->value)->first();
        if ($claimedMediaFile === null || ($claimedMediaFile->upload_object_key !== null && $claimedMediaFile->expires_at->isFuture())) {
            return;
        }
        if ($claimedMediaFile->purpose === MediaPurpose::StoreVerification->value && $claimedMediaFile->verificationSubmissions()->exists()) {
            $claimedMediaFile->forceFill(['status' => MediaFileStatus::Removed, 'upload_object_key' => null])->save();
            return;
        }
        $claimedMediaFile->delete();
    }

    public function claimExpiredUploads(int $limit): array
    {
        return DB::transaction(function () use ($limit): array {
            $uploads = MediaFile::query()->where('expires_at', '<=', now())
                ->where(function ($query): void {
                    $query->whereIn('status', [
                        MediaFileStatus::Pending->value, MediaFileStatus::Verifying->value, MediaFileStatus::Deleting->value,
                    ])->orWhere(fn ($oldUploadQuery) => $oldUploadQuery
                        ->whereIn('status', [MediaFileStatus::Expired->value, MediaFileStatus::Failed->value])->whereNotNull('upload_object_key'))
                        ->orWhere(fn ($uploadedQuery) => $uploadedQuery
                            ->where('status', MediaFileStatus::Uploaded->value)->whereNotNull('upload_object_key'));
                })->orderBy('expires_at')->limit($limit)->lock('for update skip locked')->get();

            foreach ($uploads as $upload) {
                if (in_array($upload->status, [MediaFileStatus::Pending, MediaFileStatus::Verifying], true)) {
                    $upload->forceFill(['status' => MediaFileStatus::Expired])->save();
                }
            }

            return $uploads->all();
        });
    }
}
