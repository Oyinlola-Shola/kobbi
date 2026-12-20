<?php

declare(strict_types=1);

namespace App\Services\StoreVerification\Commands;

use App\Interfaces\MediaFileRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use App\Models\User;

final readonly class RemoveStoreVerificationEvidenceCommand
{
    public function __construct(
        private MediaFileRepositoryInterface $mediaFileRepository,
        private MediaStorageInterface $mediaStorage,
    ) {
    }

    public function removeStoreVerificationEvidence(User $owner, string $storeId, string $mediaFileId): void
    {
        $mediaFile = $this->mediaFileRepository->claimStoreVerificationEvidenceRemoval($owner, $storeId, $mediaFileId);
        $this->mediaStorage->deleteObject($mediaFile->visibility, $mediaFile->object_key);
        $this->mediaFileRepository->deleteClaimedStoreMedia($mediaFile);
    }
}
