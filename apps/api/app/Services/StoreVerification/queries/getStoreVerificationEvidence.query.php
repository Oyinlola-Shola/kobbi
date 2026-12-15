<?php

declare(strict_types=1);

namespace App\Services\StoreVerification\Queries;

use App\Interfaces\StoreVerificationEvidenceRepositoryInterface;
use App\Models\User;

final readonly class GetStoreVerificationEvidenceQuery
{
    public function __construct(private StoreVerificationEvidenceRepositoryInterface $repository)
    {
    }

    public function getStoreVerificationEvidence(User $owner, string $storeId): ?array
    {
        $submission = $this->repository->findLatestForOwner($owner, $storeId);
        if ($submission === null) {
            return null;
        }
        return [
            'id' => $submission->id, 'status' => $submission->status->value,
            'reviewReason' => $submission->review_reason, 'submittedAt' => $submission->submitted_at->toIso8601String(),
            'reviewedAt' => $submission->reviewed_at?->toIso8601String(),
            'mediaFileIds' => $submission->mediaFiles->pluck('id')->values()->all(),
        ];
    }
}
