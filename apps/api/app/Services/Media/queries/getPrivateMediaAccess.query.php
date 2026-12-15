<?php

declare(strict_types=1);

namespace App\Services\Media\Queries;

use App\Configs\MediaStorageConfiguration;
use App\Interfaces\MediaFileRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use App\Models\User;
use App\Enums\PlatformPermission;
use App\Services\Administration\Queries\VerifyPlatformPermissionQuery;
use DateTimeImmutable;

final readonly class GetPrivateMediaAccessQuery
{
    public function __construct(
        private MediaFileRepositoryInterface $mediaFileRepository,
        private MediaStorageInterface $mediaStorage,
        private MediaStorageConfiguration $mediaStorageConfiguration,
        private VerifyPlatformPermissionQuery $verifyPlatformPermission,
    ) {
    }

    public function getPrivateMediaAccess(User $user, string $mediaFileId): array
    {
        $mediaFile = $this->mediaFileRepository->findPrivateUploadForAuthorizedUser($user, $mediaFileId);
        if ($mediaFile === null && $this->verifyPlatformPermission->verifyPlatformPermission($user, PlatformPermission::StoreVerificationReview)) {
            $mediaFile = $this->mediaFileRepository->findPrivateVerificationEvidenceForReviewer($mediaFileId);
        }
        $mediaFile ?? abort(404);
        $expiresAt = now()->addMinutes($this->mediaStorageConfiguration->getSignedUrlLifetimeMinutes());

        return [
            'url' => $this->mediaStorage->createSignedDownloadUrl($mediaFile->object_key, DateTimeImmutable::createFromInterface($expiresAt)),
            'expiresAt' => $expiresAt->toIso8601String(),
        ];
    }
}
