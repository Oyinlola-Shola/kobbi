<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\MediaFileStatus;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Interfaces\MediaFileRepositoryInterface;
use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EloquentMediaFileRepository implements MediaFileRepositoryInterface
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
    ): MediaFile {
        return MediaFile::query()->create([
            'store_id' => $storeId,
            'uploaded_by_user_id' => $uploader->id,
            'purpose' => $purpose,
            'status' => MediaFileStatus::Pending,
            'visibility' => $visibility,
            'original_file_name' => $fileName,
            'object_key' => $objectKey,
            'mime_type' => $mimeType,
            'expected_size_bytes' => $expectedSizeBytes,
        ]);
    }

    public function findStoreMedia(string $storeId, string $mediaFileId): MediaFile
    {
        return MediaFile::query()->where('store_id', $storeId)->whereKey($mediaFileId)->firstOrFail();
    }

    public function deletePendingStoreMedia(string $storeId, string $mediaFileId): void
    {
        MediaFile::query()->where('store_id', $storeId)->whereKey($mediaFileId)
            ->where('status', MediaFileStatus::Pending->value)->delete();
    }

    public function finishStoreMediaUpload(string $storeId, string $mediaFileId, int $actualSizeBytes): MediaFile
    {
        return DB::transaction(function () use ($storeId, $mediaFileId, $actualSizeBytes): MediaFile {
            $media = MediaFile::query()->where('store_id', $storeId)->whereKey($mediaFileId)->lockForUpdate()->firstOrFail();
            if ($media->status === MediaFileStatus::Uploaded) {
                return $media;
            }
            abort_unless($media->status === MediaFileStatus::Pending, 409);
            $media->status = MediaFileStatus::Uploaded;
            $media->actual_size_bytes = $actualSizeBytes;
            $media->uploaded_at = now();
            $media->save();

            return $media;
        });
    }

    public function failStoreMediaUpload(string $storeId, string $mediaFileId): void
    {
        MediaFile::query()->where('store_id', $storeId)->whereKey($mediaFileId)
            ->where('status', MediaFileStatus::Pending->value)->update(['status' => MediaFileStatus::Failed->value]);
    }
}
