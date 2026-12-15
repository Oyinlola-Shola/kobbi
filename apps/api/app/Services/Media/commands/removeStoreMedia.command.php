<?php

declare(strict_types=1);

namespace App\Services\Media\Commands;

use App\Interfaces\MediaFileRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use App\Models\User;

final readonly class RemoveStoreMediaCommand
{
    public function __construct(
        private MediaFileRepositoryInterface $mediaFileRepository,
        private MediaStorageInterface $mediaStorage,
    ) {
    }

    public function removeStoreMedia(User $user, string $storeId, string $mediaFileId): void
    {
        $mediaFile = $this->mediaFileRepository->claimStoreMediaRemoval($user, $storeId, $mediaFileId);
        $this->mediaStorage->deleteObject($mediaFile->visibility, $mediaFile->object_key);
        $this->mediaFileRepository->deleteClaimedStoreMedia($mediaFile);
    }
}
