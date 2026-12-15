<?php

declare(strict_types=1);

namespace App\Services\StoreVerification\Commands;

use App\Interfaces\StoreVerificationEvidenceRepositoryInterface;
use App\Models\StoreVerificationSubmission;
use App\Models\User;

final readonly class SubmitStoreVerificationEvidenceCommand
{
    public function __construct(private StoreVerificationEvidenceRepositoryInterface $repository)
    {
    }

    public function submitStoreVerificationEvidence(User $owner, string $storeId, array $mediaFileIds): StoreVerificationSubmission
    {
        return $this->repository->submitEvidence($owner, $storeId, $mediaFileIds);
    }
}
