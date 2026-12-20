<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\StoreVerificationSubmissionStatus;
use App\Models\StoreVerificationSubmission;
use App\Models\User;
use Illuminate\Support\Collection;

interface StoreVerificationEvidenceRepositoryInterface
{
    public function submitEvidence(User $owner, string $storeId, array $mediaFileIds): StoreVerificationSubmission;

    public function findLatestForOwner(User $owner, string $storeId): ?StoreVerificationSubmission;

    public function listPendingReviews(int $limit): Collection;

    public function decideReview(User $reviewer, string $submissionId, StoreVerificationSubmissionStatus $decision, string $reason): StoreVerificationSubmission;
}
