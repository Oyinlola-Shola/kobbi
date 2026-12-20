<?php

declare(strict_types=1);

namespace App\Services\StoreVerification\Commands;

use App\Errors\ValidationErrorMessage;
use App\Constants\AuditConstants;
use App\Enums\PlatformPermission;
use App\Enums\StoreVerificationSubmissionStatus;
use App\Errors\PlatformPermissionRequiredException;
use App\Interfaces\StoreVerificationEvidenceRepositoryInterface;
use App\Models\StoreVerificationSubmission;
use App\Models\User;
use App\Services\Administration\Queries\VerifyPlatformPermissionQuery;
use Illuminate\Validation\ValidationException;

final readonly class DecideStoreVerificationCommand
{
    public function __construct(
        private StoreVerificationEvidenceRepositoryInterface $repository,
        private VerifyPlatformPermissionQuery $verifyPlatformPermission,
    ) {
    }

    public function decideStoreVerification(User $reviewer, string $submissionId, StoreVerificationSubmissionStatus $decision, string $reason): StoreVerificationSubmission
    {
        if (! $this->verifyPlatformPermission->verifyPlatformPermission($reviewer, PlatformPermission::StoreVerificationReview)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::StoreVerificationReview->value);
        }
        if (! $decision->isReviewDecision()) {
            throw ValidationException::withMessages(['decision' => ValidationErrorMessage::CHOOSE_AN_APPROVAL_OR_REJECTION_DECISION]);
        }
        if (mb_strlen(trim($reason)) < AuditConstants::MINIMUM_REASON_LENGTH) {
            throw ValidationException::withMessages(['reason' => ValidationErrorMessage::PROVIDE_A_REASON_FOR_THIS_REVIEW_DECISION]);
        }
        return $this->repository->decideReview($reviewer, $submissionId, $decision, $reason);
    }
}
