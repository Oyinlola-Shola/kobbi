<?php

declare(strict_types=1);

namespace App\Services\Media\Commands;

use App\Errors\ValidationErrorMessage;
use App\Enums\MediaVisibility;
use App\Enums\MediaOwnerType;
use App\Constants\MediaUploadConstants;
use App\Configs\MediaStorageConfiguration;
use App\Interfaces\MediaFileRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use App\Models\Store;
use App\Models\User;
use App\Services\Media\Dtos\RequestMediaUploadData;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class RequestMediaUploadCommand
{
    public function __construct(
        private MediaFileRepositoryInterface $mediaFileRepository,
        private MediaStorageInterface $mediaStorage,
        private MediaStorageConfiguration $mediaStorageConfiguration,
    ) {
    }

    public function requestMediaUpload(User $user, RequestMediaUploadData $data): array
    {
        $this->validateRequest($data);
        $store = $this->authorizeStore($user, $data);
        $visibility = $data->purpose->isPublicImage() ? MediaVisibility::Public : MediaVisibility::Private;
        $expiresAt = now()->addMinutes($this->mediaStorageConfiguration->getSignedUrlLifetimeMinutes());
        $key = sprintf('%s/%s/%s', $store ? 'stores/'.$store->id : 'users/'.$user->id, $data->purpose->value, Str::uuid());
        $uploadKey = $key.'/pending';
        $mediaFile = $this->mediaFileRepository->createPendingUpload(
            $user, $data, $store, $key, $uploadKey, $visibility->value, $expiresAt->toDateTimeString(),
        );
        $upload = $this->mediaStorage->createSignedUploadUrl(
            $visibility, $uploadKey, $data->mimeType, $data->sizeInBytes, $expiresAt->toDateTimeImmutable(),
        );

        return ['mediaFile' => $mediaFile, 'upload' => $upload];
    }

    private function validateRequest(RequestMediaUploadData $data): void
    {
        if (! in_array($data->mimeType, MediaUploadConstants::ALLOWED_MIME_TYPES, true)
            || $data->sizeInBytes < MediaUploadConstants::MINIMUM_UPLOAD_BYTES
            || $data->sizeInBytes > $data->purpose->maximumUploadBytes()) {
            throw ValidationException::withMessages(['upload' => ValidationErrorMessage::THE_REQUESTED_UPLOAD_IS_NOT_ALLOWED]);
        }
        if ($data->purpose->isPublicImage() !== str_starts_with($data->mimeType, 'image/')) {
            throw ValidationException::withMessages(['mimeType' => ValidationErrorMessage::THE_FILE_TYPE_DOES_NOT_MATCH_THE_UPLOAD_PURPOSE]);
        }
        if (($data->purpose->requiresStoreOwner() && $data->ownerType !== MediaOwnerType::Store)
            || (! $data->purpose->requiresStoreOwner() && $data->ownerType !== MediaOwnerType::User)) {
            throw ValidationException::withMessages(['ownerType' => ValidationErrorMessage::THE_UPLOAD_OWNER_DOES_NOT_MATCH_THE_PURPOSE]);
        }
    }

    private function authorizeStore(User $user, RequestMediaUploadData $data): ?Store
    {
        if ($data->ownerType === MediaOwnerType::User) {
            abort_unless($data->ownerId === $user->id, 404);
            return null;
        }
        return $this->mediaFileRepository->findAuthorizedStore($user, $data->ownerId) ?? abort(404);
    }
}
