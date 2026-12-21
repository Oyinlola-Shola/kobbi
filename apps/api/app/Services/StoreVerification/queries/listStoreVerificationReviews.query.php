<?php

declare(strict_types=1);

namespace App\Services\StoreVerification\Queries;

use App\Constants\PaginationLimits;
use App\Enums\PlatformPermission;
use App\Errors\PlatformPermissionRequiredException;
use App\Interfaces\StoreVerificationEvidenceRepositoryInterface;
use App\Models\User;
use App\Services\Administration\Queries\VerifyPlatformPermissionQuery;

final readonly class ListStoreVerificationReviewsQuery
{
    public function __construct(
        private StoreVerificationEvidenceRepositoryInterface $repository,
        private VerifyPlatformPermissionQuery $verifyPlatformPermission,
    ) {
    }

    public function listStoreVerificationReviews(User $reviewer, int $limit = PaginationLimits::DEFAULT_PER_PAGE): array
    {
        if (! $this->verifyPlatformPermission->verifyPlatformPermission($reviewer, PlatformPermission::StoreVerificationReview)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::StoreVerificationReview->value);
        }
        return $this->repository->listPendingReviews(min(max($limit, PaginationLimits::MINIMUM_PER_PAGE), PaginationLimits::MAXIMUM_PER_PAGE))->map(fn ($submission): array => [
            'id' => $submission->id, 'storeId' => $submission->store_id,
            'storeName' => $submission->store->name, 'status' => $submission->status->value,
            'submittedAt' => $submission->submitted_at->toIso8601String(),
            'mediaFileIds' => $submission->mediaFiles->pluck('id')->values()->all(),
        ])->all();
    }
}
